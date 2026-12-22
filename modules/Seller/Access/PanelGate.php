<?php

declare(strict_types=1);

namespace Modules\Seller\Access;

use App\Enums\StaffPermission;
use App\Models\User;
use App\Support\SellerMembership;
use Illuminate\Support\Facades\Auth;

/**
 * What the signed-in user may do in the panel: App\Support\SellerMembership
 * asked about the current login. Screens ask here instead of reading a role.
 */
final class PanelGate
{
    public function __construct(private readonly SellerMembership $membership) {}

    public function isOwner(): bool
    {
        return $this->membership->isOwner($this->user());
    }

    public function isStaff(): bool
    {
        return $this->membership->isStaff($this->user());
    }

    public function may(StaffPermission $permission): bool
    {
        return $this->membership->may($this->user(), $permission);
    }

    /** May the signed-in user open this seller.* route. Undeclared means owner only. */
    public function mayOpen(?string $route): bool
    {
        $area = RouteAreas::of($route);

        return match (true) {
            $this->isOwner() => true,
            ! $this->isStaff() => false,
            $area instanceof StaffPermission => $this->may($area),
            default => $area === RouteAreas::EVERYONE,
        };
    }

    private function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
