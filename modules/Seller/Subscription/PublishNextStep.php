<?php

declare(strict_types=1);

namespace Modules\Seller\Subscription;

use App\Enums\StorePublishCondition;
use App\Models\Seller;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\StoreListingCount;
use App\Support\StorePublishConditions;
use Modules\Seller\Account\KycChecklist;
use Modules\Seller\Account\KycPaperState;
use Modules\Seller\Shell\DashboardLayout;

/**
 * What the popup shows instead of Publish Store while something is missing: the
 * step, and its button only where the seller can do something now. The order of
 * the conditions is StorePublishConditions' own.
 */
final class PublishNextStep
{
    public function __construct(
        private readonly StorePublishConditions $conditions,
        private readonly StoreListingCount $listings,
        private readonly ProductApprovalRepositoryContract $approvals,
        private readonly KycChecklist $kyc,
    ) {}

    /** @return array{condition: StorePublishCondition, message: string, button: ?string, route: ?string}|null null when the store may be published */
    public function for(Seller $store): ?array
    {
        $unmet = $this->conditions->unmet($store);

        return match ($unmet) {
            null => null,
            StorePublishCondition::Listings => $this->listings($store),
            StorePublishCondition::Kyc => $this->kyc($store),
            StorePublishCondition::Subscription => $this->step($unmet, $this->conditions->sellerMessage($unmet, $store), 'Choose a plan', 'seller.subscription.index'),
            StorePublishCondition::Status => $this->step($unmet, $this->conditions->sellerMessage($unmet, $store)),
        };
    }

    /** Enough of them waiting for approval already: adding more is not the step. */
    private function listings(Seller $store): array
    {
        $missing = $this->listings->remaining($store);
        $note = $this->listings->waitingNote($store);

        if ($this->approvals->newCountForSeller((int) $store->id) >= $missing) {
            return $this->step(StorePublishCondition::Listings, trim($note).' You can publish your store then.');
        }

        return $this->step(
            StorePublishCondition::Listings,
            "Add {$missing} more ".$this->listings->noun($store, $missing)." to publish.{$note}",
            'Add '.$this->listings->noun($store, 1),
            // The dashboard's first button is the store's own "add" screen.
            DashboardLayout::for($store)->buttons[0]['route'],
        );
    }

    /** Uploaded papers wait for ZooneOne, so there is nothing to press. */
    private function kyc(Seller $store): array
    {
        $states = array_column($this->kyc->requiredStates($store), 'state');

        return in_array(KycPaperState::Missing, $states, true) || in_array(KycPaperState::Rejected, $states, true)
            ? $this->step(StorePublishCondition::Kyc, 'Complete your KYC verification to publish your store.', 'Complete KYC', 'seller.kyc')
            : $this->step(StorePublishCondition::Kyc, 'Your KYC documents are under review. You can publish your store once ZooneOne approves them.');
    }

    /** @return array{condition: StorePublishCondition, message: string, button: ?string, route: ?string} */
    private function step(StorePublishCondition $condition, string $message, ?string $button = null, ?string $route = null): array
    {
        return ['condition' => $condition, 'message' => $message, 'button' => $button, 'route' => $route];
    }
}
