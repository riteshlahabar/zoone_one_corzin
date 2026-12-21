<?php

declare(strict_types=1);

namespace Modules\Seller\Staff\Livewire\Concerns;

use App\Models\SellerAccount;
use App\Models\SellerStaff;
use App\Models\User;
use App\Repositories\Contracts\SellerStaffRepositoryContract;
use Illuminate\Support\Facades\Auth;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Shell\CurrentStore;

/**
 * The owner's Staff screens: only the owner, on every call, and only staff of
 * the owner's own account; any other id is a 404.
 */
trait ManagesOwnStaff
{
    public function bootManagesOwnStaff(): void
    {
        abort_unless(app(PanelGate::class)->isOwner(), 403);
    }

    private function account(): SellerAccount
    {
        return app(CurrentStore::class)->account() ?? abort(404);
    }

    private function owner(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function ownStaff(int $id): SellerStaff
    {
        return app(SellerStaffRepositoryContract::class)->findForAccount($id, (int) $this->account()->id) ?? abort(404);
    }
}
