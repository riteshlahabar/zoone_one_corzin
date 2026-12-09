<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Support\IstDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Seller\Shell\InactivityCountdown;
use Tests\Smoke\Concerns\BuildsAnOrder;
use Tests\TestCase;

/** The dashboard's auto-deactivation warning and its days-left timer. */
final class SellerInactivityNoticeSmokeTest extends TestCase
{
    use BuildsAnOrder;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-inactivity');
        config(['seller.inactivity.days' => 30]);
    }

    public function test_the_dashboard_warns_about_automatic_deactivation(): void
    {
        $this->actingAs($this->owner)
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertSeeText('Stay active to keep your store live.')
            ->assertSeeText('use your seller account for 30 days')
            ->assertSeeText('days left');
    }

    public function test_days_left_counts_down_from_the_last_activity(): void
    {
        $this->store->forceFill(['last_active_at' => IstDate::now()->subDays(26)])->save();

        $this->assertSame(4, app(InactivityCountdown::class)->for($this->store->refresh())['daysLeft']);

        $this->store->forceFill(['last_active_at' => IstDate::now()->subDays(40)])->save();

        $this->assertSame(0, app(InactivityCountdown::class)->for($this->store->refresh())['daysLeft']);
    }

    public function test_a_store_that_is_not_approved_gets_no_timer(): void
    {
        $this->store->forceFill(['status' => 'pending'])->save();

        $this->assertNull(app(InactivityCountdown::class)->for($this->store->refresh()));
    }
}
