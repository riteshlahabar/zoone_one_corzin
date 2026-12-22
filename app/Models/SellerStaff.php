<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StaffPermission;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One staff user of a seller account: whose staff, which shops, what it may do.
 * The name, login and Active switch are on its `users` row.
 *
 * Only the seller's own words are fillable. The account and the user are set
 * once, by CreateStaffAction, so no form can move a staff row to another seller.
 */
#[Fillable(['permissions'])]
class SellerStaff extends Model
{
    protected $table = 'seller_staff';

    protected function casts(): array
    {
        return ['permissions' => 'array', 'is_active' => 'boolean'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(SellerAccount::class, 'seller_account_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The shops this user may open. */
    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Seller::class, 'seller_staff_stores', 'seller_staff_id', 'seller_id')->orderBy('sellers.id');
    }

    public function allows(StaffPermission $permission): bool
    {
        return in_array($permission->value, (array) $this->permissions, true);
    }

    protected function permissionNames(): Attribute
    {
        return Attribute::get(fn (): string => collect(StaffPermission::cases())
            ->filter(fn (StaffPermission $case): bool => $this->allows($case))
            ->map(fn (StaffPermission $case): string => $case->label())
            ->implode(', '));
    }

    protected function storeNames(): Attribute
    {
        return Attribute::get(fn (): string => $this->stores->pluck('store_name')->implode(', '));
    }
}
