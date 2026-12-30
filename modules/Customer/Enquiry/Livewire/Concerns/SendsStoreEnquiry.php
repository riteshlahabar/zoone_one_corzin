<?php

declare(strict_types=1);

namespace Modules\Customer\Enquiry\Livewire\Concerns;

use App\Actions\Booking\Data\StoreEnquiryData;
use App\Actions\Booking\SendEnquiryAction;
use App\Actions\Booking\SendStoreEnquiryAction;
use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Exceptions\BookingBlockedException;
use App\Models\Enquiry;
use App\Models\Seller;
use App\Repositories\Contracts\EnquiryRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Trader\TraderOwner;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * The enquiry window of a petrol pump or a trader. A pump is asked with a
 * message only; a trader with a product, a quantity, a grade, a place and a
 * note. The store's own type decides, never the page.
 *
 * A page passes enquiryView() to its view, includes customer::enquiry.window
 * once, and opens it with openEnquiry(store id[, product id]). The id is only
 * a wish: the store is looked up as publicly listed before anything is shown
 * or saved. A guest is sent to sign in and comes back to the same page.
 */
trait SendsStoreEnquiry
{
    public ?int $enquiryStoreId = null;

    /** @var array<string, mixed> message, product, quantity, grade, place */
    public array $enquiry = [];

    /** The page to come back to when the browser does not name it. */
    abstract private function enquiryReturnUrl(): string;

    public function openEnquiry(int $storeId, ?int $productId = null): mixed
    {
        if ($this->enquiryCustomerId() === null) {
            app(ReturnAfterSignIn::class)->rememberThisPage($this->enquiryReturnUrl());

            return $this->redirectRoute('customer.login', navigate: true);
        }

        $this->closeEnquiry();
        $this->enquiryStoreId = $storeId;
        $products = $this->enquiryProducts($this->enquiryStore()) ?? [];
        // As the window shows it: the product asked about, else the first one.
        $this->enquiry['product'] = (string) (isset($products[$productId]) ? $productId : array_key_first($products));

        return null;
    }

    public function closeEnquiry(): void
    {
        $this->enquiryStoreId = null;
        $this->enquiry = ['message' => '', 'product' => '', 'quantity' => '', 'grade' => '', 'place' => ''];
        $this->resetValidation();
    }

    public function sendEnquiry(SendStoreEnquiryAction $send): void
    {
        $customerId = $this->enquiryCustomerId() ?? abort(403);
        $store = $this->enquiryStore() ?? abort(404);
        $this->validateEnquiry($store->businessType() === BusinessType::MarketYard);

        try {
            $send->handle($customerId, (int) $store->id, StoreEnquiryData::fromArray($this->enquiry));
        } catch (BookingBlockedException $e) {
            $this->addError('enquiry.'.$e->field, $e->getMessage());
            $this->dispatch('crud-focus-invalid', field: 'enquiry.'.$e->field);

            return;
        }

        $this->closeEnquiry();
        $this->js("notify('Your enquiry was sent. The reply will appear on the page of the store.')");
    }

    /** @return array{enquiryStore: ?Seller, enquiryProducts: ?array<int, string>} for customer::enquiry.window; the store is null while it is closed */
    private function enquiryView(): array
    {
        $store = $this->enquiryStore();

        return ['enquiryStore' => $store, 'enquiryProducts' => $this->enquiryProducts($store)];
    }

    /** The signed-in customer's latest enquiry to this store and its reply, for customer::enquiry.mine. */
    private function myEnquiry(int $storeId): ?Enquiry
    {
        $customerId = $this->enquiryCustomerId();

        return $customerId === null ? null : app(EnquiryRepositoryContract::class)->latestForStore($customerId, $storeId);
    }

    /** Sellers and admins are guests on the storefront. */
    private function enquiryCustomerId(): ?int
    {
        $user = Auth::user();

        return $user?->role === UserRole::Customer ? (int) $user->id : null;
    }

    private function enquiryStore(): ?Seller
    {
        $store = $this->enquiryStoreId === null ? null : app(SellerRepositoryContract::class)->findPubliclyListed($this->enquiryStoreId);

        return $store?->businessType()?->enquiryOnly() ? $store : null;
    }

    /** @return array<int, string>|null product id => name; null when the store is not a trader */
    private function enquiryProducts(?Seller $store): ?array
    {
        return $store?->businessType() !== BusinessType::MarketYard ? null
            : app(TraderProductRepositoryContract::class)->active(TraderOwner::store((int) $store->id))->pluck('name', 'id')->all();
    }

    private function validateEnquiry(bool $forTrader): void
    {
        $message = 'max:'.SendEnquiryAction::MAX_LENGTH;

        try {
            $this->validate($forTrader ? [
                'enquiry.product' => ['nullable', 'integer'],
                'enquiry.quantity' => ['required', 'string', 'max:'.SendStoreEnquiryAction::MAX_QUANTITY],
                'enquiry.grade' => ['nullable', 'string', 'max:'.SendStoreEnquiryAction::MAX_GRADE],
                'enquiry.place' => ['nullable', 'string', 'max:'.SendStoreEnquiryAction::MAX_PLACE],
                'enquiry.message' => ['nullable', 'string', $message],
            ] : [
                'enquiry.message' => ['required', 'string', $message],
            ], [
                'enquiry.product.integer' => 'Choose a product from the list.',
                'enquiry.quantity.required' => 'Enter the quantity you need.',
                'enquiry.quantity.max' => 'Keep the quantity to '.SendStoreEnquiryAction::MAX_QUANTITY.' characters.',
                'enquiry.grade.max' => 'Keep the grade to '.SendStoreEnquiryAction::MAX_GRADE.' characters.',
                'enquiry.place.max' => 'Keep the location to '.SendStoreEnquiryAction::MAX_PLACE.' characters.',
                'enquiry.message.required' => 'Write your question.',
                'enquiry.message.max' => 'Keep it under '.SendEnquiryAction::MAX_LENGTH.' characters.',
            ]);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            $this->dispatch('crud-focus-invalid', field: (string) array_key_first($e->errors()));

            throw $e;
        }
    }
}
