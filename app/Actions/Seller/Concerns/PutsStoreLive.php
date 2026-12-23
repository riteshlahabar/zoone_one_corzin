<?php

declare(strict_types=1);

namespace App\Actions\Seller\Concerns;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Models\Seller;
use App\Models\User;
use App\Support\IstDate;

/**
 * The one write that publishes a store. It is reached for a store ZooneOne
 * approved once, or by an admin, whose publishing is the approval.
 *
 * @property-read RecordSellerEventAction $history
 */
trait PutsStoreLive
{
    /** @param  Seller  $store  its row locked by the caller */
    private function putLive(Seller $store, User $by): Seller
    {
        $store->forceFill([
            'is_published' => true,
            'publish_approved_at' => $store->publish_approved_at ?? IstDate::now(),
            'publish_requested_at' => null,
            'publish_reject_reason' => null,
        ])->save();

        $this->history->handle((int) $store->id, SellerEvent::StorePublished, $by);

        return $store->refresh();
    }
}
