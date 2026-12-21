<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\ItemChangeStatus;
use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\ItemChangeRequest;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * ZooneOne's approval of products and food items. A product is approved while
 * it is Published: nothing a seller does moves it out of that status, so no
 * second "was approved" flag is kept. Services are not reviewed.
 *
 * @mixin Item
 */
trait HasApproval
{
    /** The change waiting for ZooneOne, or refused and not corrected yet. */
    public function changeRequest(): HasOne
    {
        return $this->hasOne(ItemChangeRequest::class);
    }

    /** Whether ZooneOne approves this listing before customers see it. */
    public function needsApproval(): bool
    {
        return $this->kind === ItemKind::Product;
    }

    /** An approved product: a seller's edit of it is staged, never written to it. */
    public function isApprovedProduct(): bool
    {
        return $this->needsApproval() && $this->parent_item_id === null && $this->status === ItemStatus::Published;
    }

    public function awaitsApproval(): bool
    {
        return $this->isNewForApproval() || $this->hasChangeWaiting();
    }

    public function isNewForApproval(): bool
    {
        return $this->needsApproval() && $this->parent_item_id === null && $this->status === ItemStatus::PendingReview;
    }

    public function hasChangeWaiting(): bool
    {
        return $this->isApprovedProduct() && $this->changeRequest?->isPending() === true;
    }

    /** The status as its seller reads it: a live product may have a change waiting. */
    public function sellerStatusLabel(): string
    {
        return match (true) {
            $this->hasChangeWaiting() => $this->status->label().' · Change waiting',
            $this->isApprovedProduct() && $this->changeRequest !== null => $this->status->label().' · Change rejected',
            default => $this->status->label(),
        };
    }

    /** Why ZooneOne refused the product, or its last change; null when nothing is refused. */
    protected function rejectionReason(): Attribute
    {
        return Attribute::get(fn (): ?string => match (true) {
            ! $this->needsApproval() => null,
            $this->status === ItemStatus::Rejected => $this->status_reason,
            $this->isApprovedProduct() && $this->changeRequest?->isPending() === false => $this->changeRequest->reason,
            default => null,
        });
    }

    /** Column words for the approvals list and its export. */
    protected function approvalLabel(): Attribute
    {
        return Attribute::get(fn (): string => match (true) {
            $this->isNewForApproval() => 'New product',
            $this->hasChangeWaiting() => 'Changed after approval',
            $this->status === ItemStatus::Rejected => 'Rejected: new product',
            $this->changeRequest !== null => 'Rejected: change',
            default => $this->status->label(),
        });
    }

    /** Products only, never a variation or a service. */
    #[Scope]
    protected function reviewable(Builder $query): void
    {
        $query->where('kind', ItemKind::Product->value)->whereNull('parent_item_id');
    }

    #[Scope]
    protected function newForApproval(Builder $query): void
    {
        $query->reviewable()->where('status', ItemStatus::PendingReview->value);
    }

    #[Scope]
    protected function changeInStatus(Builder $query, ItemChangeStatus $status): void
    {
        $query->reviewable()->where('status', ItemStatus::Published->value)
            ->whereHas('changeRequest', fn (Builder $change) => $change->where('status', $status->value));
    }

    #[Scope]
    protected function awaitingApproval(Builder $query): void
    {
        $query->where(fn (Builder $any) => $any
            ->where(fn (Builder $new) => $new->newForApproval())
            ->orWhere(fn (Builder $changed) => $changed->changeInStatus(ItemChangeStatus::Pending)));
    }

    #[Scope]
    protected function approvalRejected(Builder $query): void
    {
        $query->where(fn (Builder $any) => $any
            ->where(fn (Builder $new) => $new->reviewable()->where('status', ItemStatus::Rejected->value))
            ->orWhere(fn (Builder $changed) => $changed->changeInStatus(ItemChangeStatus::Rejected)));
    }
}
