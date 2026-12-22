<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Models\SellerAccount;
use App\Models\SellerStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Seller\Account\Livewire\ChangePasswordForm;
use Modules\Seller\Staff\Livewire\StaffForm;
use Modules\Seller\Staff\Livewire\StaffList;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\Smoke\Concerns\BuildsSellerStaff;
use Tests\TestCase;

/**
 * Account → Staff, for the owner only: add, edit, switch off, delete.
 *
 *   php artisan test --filter=SellerStaffScreensSmokeTest
 */
final class SellerStaffScreensSmokeTest extends TestCase
{
    use BuildsASellerCatalog, BuildsSellerStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildOrderFixture('smoke-staff-screens');
        $this->owner->update(['phone' => '9811111111']);
    }

    public function test_the_owner_adds_a_staff_user_and_nothing_posted_changes_its_role(): void
    {
        $this->filledForm()->set('form.role', 'admin')->set('form.is_active', false)->call('submit')
            ->assertHasNoErrors()->assertSet('form.password', '')->assertRedirect(route('seller.staff.index'));

        $user = User::query()->where('email', 'asha@zooneone.test')->firstOrFail();
        $this->assertSame(UserRole::SellerStaff, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('secret-pass', $user->password));

        $staff = SellerStaff::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame((int) $this->store->seller_account_id, (int) $staff->seller_account_id);
        $this->assertSame(['orders'], $staff->permissions);
        $this->assertSame([(int) $this->store->id], array_map(intval(...), $staff->stores->modelKeys()));
    }

    public function test_every_field_has_its_own_message(): void
    {
        Livewire::actingAs($this->owner)->test(StaffForm::class)->call('submit')
            ->assertHasErrors(['form.name', 'form.phone', 'form.email', 'form.password', 'form.store_ids', 'form.permissions'])
            ->assertDispatched('crud-focus-invalid', field: 'name');
    }

    public function test_a_login_in_use_or_a_foreign_shop_is_refused(): void
    {
        $this->filledForm()->set('form.phone', '9811111111')->call('submit')->assertHasErrors('form.phone')->assertSet('form.password', '');
        $this->filledForm()->set('form.email', $this->customer->email)->call('submit')->assertHasErrors('form.email');
        $this->filledForm()->set('form.store_ids', ['999999'])->call('submit')->assertHasErrors('form.store_ids.0');
        $this->filledForm()->set('form.permissions', ['wallet'])->call('submit')->assertHasErrors('form.permissions.0');
    }

    public function test_an_empty_password_keeps_the_present_one(): void
    {
        $staff = $this->makeStaff([StaffPermission::Orders]);

        Livewire::actingAs($this->owner)->test(StaffForm::class, ['id' => $staff->id])
            ->assertSet('form.password', '')->set('form.name', 'Renamed')->call('submit')->assertHasNoErrors();

        $this->assertSame('Renamed', $staff->user->fresh()->name);
        $this->assertTrue(Hash::check('password', $staff->user->fresh()->password));
    }

    public function test_another_owner_cannot_touch_the_user(): void
    {
        $staff = $this->makeStaff([StaffPermission::Orders]);
        $rival = User::query()->create(['name' => 'Rival', 'email' => 'rival@zooneone.test', 'password' => 'password', 'role' => UserRole::Seller, 'is_active' => true]);
        SellerAccount::query()->create(['user_id' => $rival->id]);

        $this->actingAs($rival)->get(route('seller.staff.edit', $staff->id))->assertNotFound();
        Livewire::actingAs($rival)->test(StaffList::class)->call('toggleActive', $staff->id)->assertNotFound();
        $this->assertTrue($staff->user->fresh()->is_active);
    }

    public function test_a_staff_user_cannot_use_the_staff_screens(): void
    {
        $user = $this->makeStaff(StaffPermission::cases())->user;

        Livewire::actingAs($user)->test(StaffList::class)->assertForbidden();
        Livewire::actingAs($user)->test(StaffForm::class)->assertForbidden();
    }

    public function test_delete_is_refused_once_the_user_has_worked(): void
    {
        $idle = $this->makeStaff([StaffPermission::Orders]);
        $worked = $this->makeStaff([StaffPermission::Orders]);
        // Held before the delete: the relation reads null once the row is gone.
        [$idleUser, $workedUser] = [$idle->user, $worked->user];
        $this->makeOrder([[$this->makePublishedItem(), 1]])->forceFill(['status_changed_by' => $worked->user_id])->save();

        Livewire::actingAs($this->owner)->test(StaffList::class)
            ->call('rowAction', 'delete', $idle->id)
            ->call('rowAction', 'delete', $worked->id)->assertSee('cannot be deleted');

        $this->assertModelMissing($idleUser);
        $this->assertModelExists($workedUser);
    }

    public function test_a_staff_user_changes_only_its_own_password(): void
    {
        $user = $this->makeStaff([StaffPermission::Orders])->user;

        Livewire::actingAs($user)->test(ChangePasswordForm::class)
            ->set('form.owner_name', 'Someone else')->set('form.owner_email', 'else@zooneone.test')
            ->set('form.current_password', 'password')->set('form.password', 'new-password')->set('form.password_confirmation', 'new-password')
            ->call('submit')->assertHasNoErrors();

        $after = $user->fresh();
        $this->assertSame([$user->name, $user->email], [$after->name, $after->email]);
        $this->assertTrue(Hash::check('new-password', $after->password));
    }

    public function test_shop_settings_staff_cannot_change_the_licences_or_the_owners_login(): void
    {
        $this->store->account->update(['gstin' => '27AAAAA0000A1Z5']);

        Livewire::actingAs($this->makeStaff([StaffPermission::Settings])->user)->test(StoreProfileForm::class)
            ->assertDontSee('GSTIN')->assertDontSee('Your login email')
            ->set('form.gstin', '29BBBBB0000B1Z5')
            ->set('form.owner_name', 'Taken over')->set('form.owner_email', 'taken-over@zooneone.test')
            ->call('submit')->assertHasNoErrors();

        $this->assertSame('27AAAAA0000A1Z5', $this->store->account->fresh()->gstin);
        $this->assertSame([$this->owner->name, $this->owner->email], [$this->owner->fresh()->name, $this->owner->fresh()->email]);
    }

    private function filledForm(): Testable
    {
        return Livewire::actingAs($this->owner)->test(StaffForm::class)
            ->set('form.name', 'Asha')->set('form.phone', '9833333333')->set('form.email', 'Asha@zooneone.test')
            ->set('form.password', 'secret-pass')->set('form.store_ids', [(string) $this->store->id])->set('form.permissions', ['orders']);
    }
}
