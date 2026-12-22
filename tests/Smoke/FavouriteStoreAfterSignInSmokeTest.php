<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Engagement\FavouriteStoreAction;
use App\Enums\UserRole;
use App\Models\FavouriteStore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Customer\Account\Livewire\LoginRegister;
use Modules\Customer\Engagement\Livewire\FavouriteStoreButton;
use Modules\Customer\Shell\SignIn\ContinueAfterSignIn;
use Tests\Smoke\Concerns\BuildsACustomerBasket;
use Tests\TestCase;

/**
 * "Add to favourites" on a store, tapped by a guest: sign in, come back to
 * the same page with the store saved, the store checked again first.
 *
 *   php artisan test --filter=FavouriteStoreAfterSignInSmokeTest
 */
final class FavouriteStoreAfterSignInSmokeTest extends TestCase
{
    use BuildsACustomerBasket;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildBasketFixture('fav-store');
    }

    public function test_a_guest_signs_in_and_returns_to_the_store_with_it_saved(): void
    {
        $this->guestTapsTheButton();
        $this->assertSame(0, FavouriteStore::query()->count(), 'Nothing is saved before sign-in.');

        $this->signIn()->assertRedirect($this->storeUrl());

        $this->assertTrue(FavouriteStore::query()
            ->where('customer_id', $this->customer->id)->where('seller_id', $this->store->id)->exists());
        $this->assertSame(
            "{$this->store->store_name} is saved to your favourite stores.",
            session(ContinueAfterSignIn::NOTICE)['message'],
        );
    }

    public function test_a_store_hidden_meanwhile_is_not_saved_and_says_so(): void
    {
        $this->guestTapsTheButton();
        $this->store->refresh()->forceFill(['is_published' => false])->save();

        // Its own page is a 404 now, so the customer lands on the home page.
        $this->signIn()->assertRedirect(route('customer.home'));

        $this->assertSame(0, FavouriteStore::query()->count());
        $this->assertSame('That store is no longer available.', session(ContinueAfterSignIn::NOTICE)['message']);
        $this->assertTrue(session(ContinueAfterSignIn::NOTICE)['failed']);
    }

    public function test_only_the_signed_in_customers_favourites_change(): void
    {
        $stranger = User::query()->create([
            'name' => 'Someone Else',
            'email' => 'fav-store-stranger@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);
        app(FavouriteStoreAction::class)->handle($stranger, $this->store);

        $this->guestTapsTheButton();
        $this->signIn();

        $this->assertSame(1, FavouriteStore::query()->where('customer_id', $stranger->id)->count());
        $this->assertSame(1, FavouriteStore::query()->where('customer_id', $this->customer->id)->count());
    }

    public function test_opening_login_directly_drops_the_waiting_store(): void
    {
        $this->guestTapsTheButton();
        // The header link, opened later from another page: a new errand.
        $this->travel(5)->minutes();
        Livewire::withHeaders(['Referer' => route('customer.home')])->test(LoginRegister::class);

        $this->signIn()->assertRedirect(route('customer.home'));
        $this->assertSame(0, FavouriteStore::query()->count());
    }

    private function guestTapsTheButton(): void
    {
        Livewire::withHeaders(['Referer' => $this->storeUrl()])
            ->test(FavouriteStoreButton::class, ['sellerId' => $this->store->id])
            ->call('toggle')
            ->assertRedirect(route('customer.login'));
    }

    private function signIn(): Testable
    {
        return Livewire::test(LoginRegister::class)
            ->set('email', $this->customer->email)
            ->set('password', 'password')
            ->call('signIn');
    }

    private function storeUrl(): string
    {
        return route('customer.store', ['id' => $this->store->id]);
    }
}
