<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Models\Item;
use Modules\Customer\Service\Support\PickedServices;

/**
 * Book Now for everything added at one shop, in the bar of /stores/{id} and
 * on /cart: the booking page opens with all of it already ticked.
 *
 * The screen includes customer::shell.notify-script for the message.
 */
trait BooksAddedServices
{
    /** @param array{services: list<Item>, said: list<string>} $added as PickedServices read it in this request */
    private function bookAll(int $shopId, array $added): mixed
    {
        ['services' => $services, 'said' => $said] = $added;

        if ($services === [] && $said === []) {
            // Taken out on another tab.
            $this->dispatch('cart-notify', message: 'Please add a service first.');
        }

        // One was switched off while the page was open: the customer sees the new total first.
        if ($services === [] || $said !== []) {
            return null;
        }

        return $this->redirectRoute('customer.book', ['id' => app(PickedServices::class)->openBooking($shopId, $services)], navigate: true);
    }
}
