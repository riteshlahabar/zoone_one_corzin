<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\StorePublishState;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * ZooneOne's approval of a store before it is published the first time. The
 * columns are written only by PublishStoreAction and DecideStorePublishAction
 * and are not fillable. Approval is given once: a store unpublished later
 * keeps it.
 *
 * @mixin Seller
 */
trait HasPublishApproval
{
    protected function initializeHasPublishApproval(): void
    {
        $this->mergeCasts(['publish_requested_at' => 'datetime', 'publish_approved_at' => 'datetime']);
    }

    public function awaitsPublishApproval(): bool
    {
        return $this->publish_requested_at !== null;
    }

    public function isApprovedToPublish(): bool
    {
        return $this->publish_approved_at !== null;
    }

    public function publishState(): StorePublishState
    {
        return match (true) {
            $this->is_published => StorePublishState::Published,
            $this->awaitsPublishApproval() => StorePublishState::Waiting,
            $this->publish_reject_reason !== null => StorePublishState::Rejected,
            default => StorePublishState::Unpublished,
        };
    }

    #[Scope]
    protected function awaitingPublishApproval(Builder $query): void
    {
        $query->whereNotNull('sellers.publish_requested_at');
    }
}
