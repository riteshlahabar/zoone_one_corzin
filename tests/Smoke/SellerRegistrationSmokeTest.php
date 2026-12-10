<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\SellerAccountEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Smoke\Concerns\OpensAStore;
use Tests\TestCase;

/**
 * Opening a store: what /seller/register writes.
 *
 * The refusals are in SellerRegistrationRefusalsSmokeTest; the approval half
 * of the flow (/seller/status, /seller/kyc, the admin's approve and reject
 * screens) was built first and is covered by SellerKycSmokeTest and
 * AdminPanelSmokeTest. This file covers the half that was missing — that a
 * store can be created at all, and that it is created unable to trade.
 *
 *   php artisan test --testsuite=Smoke
 */
final class SellerRegistrationSmokeTest extends TestCase
{
    use OpensAStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAVerticalAndAPincode();
    }

    /** The screen a guest clicking "Become a Seller" lands on. */
    public function test_the_registration_screen_loads_for_a_guest(): void
    {
        $this->get(route('seller.register'))->assertOk();
    }

    /**
     * A signed-in seller has no business on it — `guest` sends them away
     * rather than letting them open a second store from inside the panel.
     */
    public function test_a_signed_in_user_is_redirected_away(): void
    {
        $user = User::query()->create([
            'name' => 'Existing',
            'email' => 'existing@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('seller.register'))
            ->assertRedirect();
    }

    /**
     * The whole point of the phase: both rows exist, the owner is a seller
     * account so the KYC screens open to them, and the store cannot trade.
     */
    public function test_registering_creates_a_pending_store_and_signs_the_owner_in(): void
    {
        $this->fillTheForm(['email' => 'Anil@Example.COM'])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('seller.status'));

        $seller = Seller::query()->firstOrFail();

        $this->assertSame('Sharma Dairy', $seller->store_name);
        $this->assertSame('sharma-dairy', $seller->slug);
        $this->assertSame(SellerStatus::Pending, $seller->status);
        $this->assertNull($seller->approved_at);
        $this->assertSame($this->vertical->id, $seller->super_category_id);

        // The owner is a Seller account from the start: EnsureSellerRole is
        // what lets a pending store reach /seller/kyc, which is how it earns
        // approval. A Customer account here would be a locked door.
        $owner = $seller->owner;

        $this->assertSame(UserRole::Seller, $owner->role);
        $this->assertTrue($owner->is_active);
        $this->assertAuthenticatedAs($owner);

        // Lowercased, like both other front doors, or the address would never
        // match again at sign-in.
        $this->assertSame('anil@example.com', $owner->email);
        $this->assertTrue(Hash::check('opensesame', $owner->password));
    }

    /**
     * City, state, lat and lng are the pincode centroid's, never typed. The
     * form has no field for any of them.
     */
    public function test_the_store_is_placed_on_the_pincode_centroid(): void
    {
        $this->register();

        $seller = Seller::query()->firstOrFail();

        $this->assertSame('Pune', $seller->city);
        $this->assertSame('Maharashtra', $seller->state);
        $this->assertSame('411001', $seller->pincode);
        $this->assertSame('18.5204000', $seller->lat);
        $this->assertSame('73.8567000', $seller->lng);
    }

    /** Two honest stores share a name often enough; the slug is unique anyway. */
    public function test_a_duplicate_store_name_gets_its_own_slug(): void
    {
        $this->register(['email' => 'first@zooneone.test']);
        $this->register(['email' => 'second@zooneone.test']);

        $slugs = Seller::query()->orderBy('id')->pluck('slug')->all();

        $this->assertSame(['sharma-dairy', 'sharma-dairy-2'], $slugs);
    }

    /** The pincode echoes back where the store is being placed, before submit. */
    public function test_the_pincode_resolves_to_a_place_on_the_form(): void
    {
        $this->fillTheForm()
            ->assertSet('resolvedPlace', 'Pune, Maharashtra')
            ->set('pincode', '999999')
            ->assertSet('resolvedPlace', '');
    }

    /** Account history starts with one "registered" event by the seller. */
    public function test_registering_records_one_seller_event(): void
    {
        $this->register();

        $event = SellerAccountEvent::query()->sole();
        $seller = Seller::query()->firstOrFail();

        $this->assertSame(SellerEvent::Registered, $event->event);
        $this->assertSame(SellerEventActor::Seller, $event->actor_type);
        $this->assertSame((int) $seller->user_id, (int) $event->actor_user_id);
        $this->assertSame((int) $seller->id, (int) $event->seller_id);
    }
}
