<?php

declare(strict_types=1);

namespace Modules\Seller\Auth\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Account\AccountKycStatus;
use Modules\Seller\Account\KycChecklist;
use Modules\Seller\Shell\CurrentStore;

/**
 * Account status (multiple stores, requirement 3): where the seller account's
 * common KYC stands, with the message and button for it — Complete KYC,
 * under review, Update KYC with the reason, or Add Store once approved.
 * Read-only; the decisions are ZooneOne's.
 */
#[Layout('cuba.layouts.master')]
final class ApprovalStatus extends Component
{
    public function render(): View
    {
        $account = app(CurrentStore::class)->account();
        abort_if($account === null, 404);

        $status = app(AccountKycStatus::class);
        $state = $status->of($account);

        return view('seller-auth::approval-status', [
            'account' => $account,
            'state' => $state,
            'message' => $status->message($state),
            'action' => $status->action($state),
            'requirements' => $requirements = app(KycChecklist::class)->requiredStates($account),
            'steps' => app(ApprovalSteps::class)->for($account, $requirements, $state === AccountKycStatus::APPROVED),
            'documents' => $account->documents()->asked()->latest()->get(),
            'storeCount' => $account->stores()->count(),
        ])->layoutData([
            'pageTitle' => 'Account status',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'Account status']],
        ]);
    }
}
