<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Actions\Seller\Data\SellerRegistrationData;
use App\Actions\Seller\RegisterSellerAction;
use App\Exceptions\RegistrationBlockedException;
use App\Models\SuperCategory;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\IndianStates;
use App\Support\Pincode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Auth\Livewire\Concerns\ValidatesRegistration;

/**
 * Vendor registration, client design: owner, mobile, email, what the store
 * lists (the Product / Services / Both super-category), business name,
 * address + pincode, business category, password and terms.
 *
 * Two steps on one screen. The first submit validates the details and opens
 * the verification box; the second checks the code and creates the owner
 * account and a Pending store, then signs the owner in and lands on
 * /seller/status. The code is a fixed value from config/seller.php until an
 * SMS or mail sender is wired in.
 */
#[Layout('seller-auth::layouts.partner', ['title' => 'Create Vendor Account'])]
final class Register extends Component
{
    use ValidatesRegistration;

    public string $ownerName = '';

    public string $phone = '';

    public string $email = '';

    public ?int $superCategoryId = null;

    public string $storeName = '';

    public string $addressLine = '';

    public string $addressLine2 = '';

    public string $landmark = '';

    public string $city = '';

    public string $state = '';

    public string $pincode = '';

    public ?int $categoryId = null;

    public string $password = '';

    public bool $acceptTerms = false;

    /** True once the details passed and the verification box is open. */
    public bool $otpSent = false;

    public string $otp = '';

    /** Filled from the centroid once the pincode is six valid digits. */
    public string $resolvedPlace = '';

    public function mount(): void
    {
        $this->superCategoryId = $this->verticals()->first()?->id;
    }

    public function render(): View
    {
        // Admin → Business settings can close self-signup; checked on every
        // render, so a form opened before the switch closes on its next submit.
        if (! $this->signupOpen()) {
            return view('seller-auth::register-closed');
        }

        return view('seller-auth::register', [
            'states' => IndianStates::ALL,
            'verticals' => $this->verticals(),
            'categoryOptions' => $this->categories(),
        ]);
    }

    /** A new super-category has its own categories; the old pick no longer applies. */
    public function updatedSuperCategoryId(): void
    {
        $this->categoryId = null;
    }

    /** Echo back where the pincode places the store, before submitting. */
    public function updatedPincode(): void
    {
        $this->resolvedPlace = '';

        if (! Pincode::isValid($this->pincode)) {
            return;
        }

        $centroid = app(PincodeRepositoryContract::class)->centroid(Pincode::normalise($this->pincode));

        if ($centroid !== null) {
            $this->resolvedPlace = "{$centroid->city}, {$centroid->state}";
            // A convenience, not a lock: the owner may still correct either.
            $this->city = $this->city !== '' ? $this->city : (string) $centroid->city;
            $this->state = $this->state !== '' ? $this->state : (string) (IndianStates::canonical((string) $centroid->state) ?? '');
        }
    }

    /** Back from the verification box to edit the details. */
    public function backToDetails(): void
    {
        $this->otpSent = false;
        $this->otp = '';
        $this->resetErrorBag('otp');
    }

    public function submit(): mixed
    {
        if (! $this->signupOpen()) {
            return null;
        }

        if (! $this->otpSent) {
            $this->validateAndFocus($this->rules());
            $this->otpSent = true;

            return null;
        }

        $this->validateAndFocus([...$this->rules(), 'otp' => ['required', 'string']]);

        if (! hash_equals((string) config('seller.registration_otp'), trim($this->otp))) {
            $this->addError('otp', 'That verification code is not correct.');
            $this->dispatch('crud-focus-invalid', field: 'otp');

            return null;
        }

        return $this->createAccount();
    }

    private function createAccount(): mixed
    {
        $this->ensureNotThrottled();

        try {
            $seller = app(RegisterSellerAction::class)->handle(SellerRegistrationData::fromArray([
                'owner_name' => $this->ownerName,
                'email' => $this->email,
                'phone' => $this->phone,
                'password' => $this->password,
                'super_category_id' => $this->superCategoryId,
                'category_id' => $this->categoryId,
                'store_name' => $this->storeName,
                'address_line' => $this->addressLine,
                'address_line_2' => $this->addressLine2,
                'landmark' => $this->landmark,
                'city' => $this->city,
                'state' => $this->state,
                'pincode' => $this->pincode,
            ]));
        } catch (RegistrationBlockedException $e) {
            // The refusal lands on the field it is about, and the details
            // form is shown again so it can be fixed.
            $field = str_contains(strtolower($e->getMessage()), 'pincode') || str_contains($e->getMessage(), 'on the map') ? 'pincode'
                : (str_contains($e->getMessage(), 'business category') ? 'categoryId' : 'superCategoryId');
            $this->otpSent = false;
            $this->addError($field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $field);

            return null;
        }

        // Counted on success alone: "how many stores may one connection open".
        RateLimiter::hit($this->throttleKey(), decaySeconds: 3600);

        Auth::login($seller->owner);
        session()->regenerate();

        // Not the dashboard: EnsureSellerApproved would bounce a pending store.
        return $this->redirectRoute('seller.status', navigate: false);
    }

    private function signupOpen(): bool
    {
        return app(BusinessSettingRepositoryContract::class)->current()->seller_signup_enabled;
    }

    /** @return Collection<int, SuperCategory> The three typed rows a store may sell under. */
    private function verticals(): Collection
    {
        return SuperCategory::query()->active()->whereNotNull('type')->ordered()->get();
    }

    /** @return Collection<int, string> id => name of the chosen super-category's categories. */
    private function categories(): Collection
    {
        return $this->superCategoryId === null
            ? collect()
            : collect(app(CatalogRepositoryContract::class)->activeCategoryOptions($this->superCategoryId));
    }

    /**
     * Keyed by IP alone: a signup has no account to key on. Five new stores an
     * hour from one connection is above honest use and below an account factory.
     */
    private function ensureNotThrottled(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), maxAttempts: 5)) {
            return;
        }

        $minutes = (int) ceil(RateLimiter::availableIn($this->throttleKey()) / 60);
        $this->otpSent = false;
        $this->dispatch('crud-focus-invalid', field: 'email');

        throw ValidationException::withMessages([
            'email' => "Several stores have already been registered from here. Try again in {$minutes} minutes.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'seller-register:'.request()->ip();
    }
}
