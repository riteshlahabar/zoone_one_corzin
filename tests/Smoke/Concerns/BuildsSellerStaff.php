<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\SellerStaff\CreateStaffAction;
use App\Actions\SellerStaff\Data\StaffData;
use App\Enums\StaffPermission;
use App\Models\Seller;
use App\Models\SellerStaff;

/** A staff user of the fixture's owner, made by the real Action. Use beside BuildsASellerStore. */
trait BuildsSellerStaff
{
    private int $staffMade = 0;

    /**
     * @param  list<StaffPermission>  $permissions
     * @param  list<Seller>|null  $stores  the fixture's store when null
     */
    private function makeStaff(array $permissions, ?array $stores = null): SellerStaff
    {
        $number = ++$this->staffMade;

        return app(CreateStaffAction::class)->handle($this->store->account()->firstOrFail(), StaffData::fromArray([
            'name' => "Staff {$number}",
            'phone' => '98222222'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            'email' => "staff{$number}@zooneone.test",
            'password' => 'password',
            'store_ids' => array_map(fn (Seller $store): int => (int) $store->id, $stores ?? [$this->store]),
            'permissions' => array_map(fn (StaffPermission $permission): string => $permission->value, $permissions),
        ]), $this->owner);
    }

    /** Another store of the same owner. */
    private function makeSecondStore(string $name = 'Second Shop'): Seller
    {
        $second = $this->store->replicate(['slug', 'store_name']);
        $second->forceFill(['store_name' => $name, 'slug' => str($name)->slug()->value()])->save();

        return $second->refresh();
    }
}
