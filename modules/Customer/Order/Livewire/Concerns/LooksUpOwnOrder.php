<?php

declare(strict_types=1);

namespace Modules\Customer\Order\Livewire\Concerns;

use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * "Track another order" from the tracking design.
 *
 * The lookup is a search of the signed-in customer's own history and nothing
 * wider: it starts from OrderRepository::historyQuery(Auth::id()), so an order
 * number belonging to somebody else reports "not found" in the same words as a
 * number that does not exist. Enumerating order numbers therefore tells an
 * attacker nothing, and the found id is handed to the gated tracking route,
 * which scopes the record again on arrival.
 */
trait LooksUpOwnOrder
{
    public string $lookup = '';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'lookup' => ['required', 'string', 'max:24'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lookup.required' => 'Enter the order number printed on your receipt, for example ZO-261204-K7M2QP.',
            'lookup.max' => 'An order number is at most 24 characters.',
        ];
    }

    public function trackLookup(): void
    {
        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: 'lookup');

            throw $e;
        }

        $id = $this->findOwnOrderId(trim($this->lookup));

        if ($id === null) {
            $this->addError('lookup', 'No order of yours matches that number.');
            $this->dispatch('crud-focus-invalid', field: 'lookup');

            return;
        }

        $this->redirectRoute('customer.order.tracking', ['id' => $id], navigate: false);
    }

    private function findOwnOrderId(string $number): ?int
    {
        $order = app(OrderRepositoryContract::class)
            ->historyQuery((int) Auth::id())
            ->where('order_number', mb_strtoupper($number))
            ->first();

        return $order === null ? null : (int) $order->id;
    }
}
