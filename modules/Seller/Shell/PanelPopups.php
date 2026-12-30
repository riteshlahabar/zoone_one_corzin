<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\StaffPermission;
use App\Models\Seller;
use App\Support\PublishInvitation;
use Modules\Seller\Access\PanelGate;

/**
 * Which popup a page opens by itself for the open store, one at most:
 * publishing goes first, and the offer popup keeps its turn for a later visit.
 * The Dashboard and My Stores both ask here.
 */
final class PanelPopups
{
    public function __construct(
        private readonly PanelGate $gate,
        private readonly CurrentStore $current,
        private readonly PublishInvitation $publish,
        private readonly OfferInvitation $offer,
    ) {}

    /** @return array{publishFor: ?int, offerFor: ?int} the store each popup is for, null when it is not due */
    public function due(?Seller $open): array
    {
        if ($open === null) {
            return ['publishFor' => null, 'offerFor' => null];
        }

        // Another store's plan may have started while the seller was away: a new sign-in opens the first store.
        $publishFor = $this->gate->isOwner() ? $this->publish->due($this->current->stores(), $open)?->id : null;
        $offerDue = $publishFor === null && $this->gate->may(StaffPermission::Coupons) && $this->offer->isDue($open);

        return ['publishFor' => $publishFor, 'offerFor' => $offerDue ? (int) $open->id : null];
    }
}
