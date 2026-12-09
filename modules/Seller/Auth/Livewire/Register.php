<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use App\Actions\Seller\Data\SellerRegistrationData;
use App\Actions\Seller\RegisterSellerAction;
use App\Exceptions\RegistrationBlockedException;
use App\Models\SuperCategory;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Support\Pincode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Opening a store — the front door the seller panel never had.
 *
 * /seller/kyc, /seller/status and the admin's approve/reject screens were all
 * built first and had nothing to act on: no production code created a seller
 * account, so sellers existed only inside tests.
 *
 * Eight fields, and the list is short on purpose. Everything else the sellers
 * table holds arrives later, from somewhere better placed to know it:
 *
 *   city, state, lat, lng   the pincode centroid, resolved by the Action
 *   gstin, fssai            KYC, which is a screen of its own
 *   timings, zone, floor    the store's own settings, after sign-in
 *   commission              an admin decision
 *
 * The store is created Pending and the owner is signed straight in, landing on
 * /seller/status — which already reports the decision and which documents are
 * still unverified. So this screen hands over to a flow that was finished
 * before it existed, and duplicates none of it.
 *
 * Throttling and the invalid-field dispatch are inline private methods rather
 * than traits, matching Login.php beside it. The Customer module already
 * carries five copies of a FocusesFirstInvalidField trait; a sixth here would
 * make the duplication worse, not better.
 */
#[Layout('seller-auth::layouts.guest')]
final class Register extends Component
{
    public string $ownerName = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public string $storeName = '';

    public ?int $superCategoryId = null;

    public string $addressLine = '';

    public string $pincode = '';

    /** Filled from the centroid once the pincode is six valid digits. */
    public string $resolvedPlace = '';

    public function render(): View
    {
        return view('seller-auth::register', [
            'verticals' => $this->verticals(),
        ]);
    }

    /**
     * Echo back the city and state the pincode resolves to, so the owner sees
     * where the store is being placed before submitting rather than after. It
     * is also the only warning that a pincode is outside the dataset, which
     * the Action would otherwise refuse only on submit.
     */
    public function updatedPincode(): void
    {
        $this->resolvedPlace = '';

        if (! Pincode::isValid($this->pincode)) {
            return;
        }

        $centroid = app(PincodeRepositoryContract::class)
            ->centroid(Pincode::normalise($this->pincode));

        if ($centroid !== null) {
            $this->resolvedPlace = "{$centroid->city}, {$centroid->state}";
        }
    }

    public function submit(): mixed
    {
        $this->validateAndFocus();

        $this->ensureNotThrottled();

        try {
            $seller = app(RegisterSellerAction::class)->handle(
                SellerRegistrationData::fromArray([
                    'owner_name' => $this->ownerName,
                    'email' => $this->email,
                    'phone' => $this->phone,
                    'password' => $this->password,
                    'super_category_id' => $this->superCategoryId,
                    'store_name' => $this->storeName,
                    'address_line' => $this->addressLine,
                    'pincode' => $this->pincode,
                ]),
            );
        } catch (RegistrationBlockedException $e) {
            // Not a throttle hit: the form was well formed, and punishing
            // someone for a pincode we do not hold would be punishing our own
            // incomplete dataset. The refusal lands on the field it is about.
            $field = str_contains($e->getMessage(), 'on the map')
                ? 'pincode'
                : 'superCategoryId';

            $this->addError($field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: $field);

            return null;
        }

        // Counted on success alone, so the limit is "how many stores may one
        // connection open", not "how many typos may one person make".
        RateLimiter::hit($this->throttleKey(), decaySeconds: 3600);

        Auth::login($seller->owner);
        session()->regenerate();

        // Not the dashboard: EnsureSellerApproved would bounce a pending store
        // straight back out of it.
        return $this->redirectRoute('seller.status', navigate: false);
    }

    /**
     * What a store may sell: the three fixed rows — Product, Services, Both.
     * Inactive ones are absent, which is why the Action re-checks the posted
     * id rather than trusting it.
     *
     * @return Collection<int, SuperCategory>
     */
    private function verticals(): Collection
    {
        return SuperCategory::query()->active()->whereNotNull('type')->ordered()->get();
    }

    /**
     * Validate, then name the first invalid field in on-screen order — not the
     * first the validator happens to report, which is rule order. The error bag
     * is filled by hand because Livewire populates it from its own exception()
     * hook, after this method has unwound.
     */
    private function validateAndFocus(): void
    {
        try {
            $this->validate($this->rules(), $this->messages());
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            foreach (self::FIELD_ORDER as $field) {
                if ($this->getErrorBag()->has($field)) {
                    $this->dispatch('crud-focus-invalid', field: $field);

                    break;
                }
            }

            throw $e;
        }
    }

    /** On-screen order, for the scroll-to-first-invalid rule. */
    private const FIELD_ORDER = [
        'storeName', 'superCategoryId', 'addressLine', 'pincode',
        'ownerName', 'email', 'phone', 'password', 'passwordConfirmation',
    ];

    /**
     * Keyed by IP alone, unlike the two sign-in throttles.
     *
     * A signup has no existing account to key on: an attacker varies the email
     * by definition, so an email-keyed limit on this form would reset itself
     * on every attempt and limit nothing. Five new stores an hour from one
     * connection is well above honest use and well below an account factory.
     */
    private function ensureNotThrottled(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), maxAttempts: 5)) {
            return;
        }

        $minutes = (int) ceil(RateLimiter::availableIn($this->throttleKey()) / 60);

        $this->dispatch('crud-focus-invalid', field: 'email');

        throw ValidationException::withMessages([
            'email' => "Several stores have already been registered from here. Try again in {$minutes} minutes.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'seller-register:'.request()->ip();
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'ownerName' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            // Required, unlike the customer's: it is the store's public contact
            // number as well as the owner's, and sellers.phone is NOT NULL.
            'phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/'],
            'password' => ['required', 'string', 'min:8', 'same:passwordConfirmation'],
            'passwordConfirmation' => ['required', 'string'],
            'storeName' => ['required', 'string', 'max:150'],
            'superCategoryId' => ['required', 'integer',
                Rule::exists('super_categories', 'id')->whereNotNull('type')],
            'addressLine' => ['required', 'string', 'max:255'],
            'pincode' => ['required', 'string', Pincode::RULE],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'ownerName.required' => 'Please enter your full name.',
            'ownerName.max' => 'Your name cannot exceed 150 characters.',
            'email.required' => 'Please enter the email address you want to sign in with.',
            'email.email' => 'That does not look like a valid email address.',
            'email.unique' => 'An account already uses that email address. Sign in instead.',
            'email.max' => 'An email address cannot exceed 150 characters.',
            'phone.required' => 'Enter the mobile number for this store.',
            'phone.regex' => 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.',
            'password.required' => 'Please choose a password.',
            'password.min' => 'A password needs at least 8 characters.',
            'password.same' => 'The two passwords do not match.',
            'passwordConfirmation.required' => 'Repeat the password to confirm it.',
            'storeName.required' => 'Enter the name customers will see.',
            'storeName.max' => 'A store name cannot exceed 150 characters.',
            'superCategoryId.required' => 'Choose what this store sells: Product, Services or Both.',
            'superCategoryId.integer' => 'Choose what this store sells: Product, Services or Both.',
            'superCategoryId.exists' => 'Choose Product, Services or Both from the list.',
            'addressLine.required' => 'Enter the street address of the store.',
            'addressLine.max' => 'An address cannot exceed 255 characters.',
            'pincode.required' => 'Enter the 6-digit pincode of the store.',
            'pincode.regex' => Pincode::MESSAGE,
        ];
    }
}
