<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Subscription\Data\SubscriptionPlanData;
use App\Actions\Subscription\RequestSubscriptionAction;
use App\Actions\Subscription\SaveSubscriptionPlanAction;
use App\Enums\SubscriptionStatus;
use App\Models\SellerSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Tests\Smoke\Concerns\BuildsASellerCatalog;
use Tests\TestCase;

/**
 * A Livewire button press is its own HTTP request to /livewire/update, which
 * does not run the page's route group. The panel gates are registered as
 * persistent middleware so they run there too. This drives the real endpoint:
 * an admin page's snapshot, replayed by a non-admin, must be refused.
 */
final class LivewireActionGateSmokeTest extends TestCase
{
    use BuildsASellerCatalog, RefreshDatabase;

    private SellerSubscription $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildOrderFixture('smoke-livewire-gate');
        $plan = app(SaveSubscriptionPlanAction::class)->handle(SubscriptionPlanData::fromArray([
            'name' => 'Starter', 'price_rupees' => '499', 'duration_days' => 30, 'is_active' => true,
        ]));
        $this->request = app(RequestSubscriptionAction::class)->handle($this->store, $plan, 'UTR123456', $this->owner);
    }

    public function test_a_non_admin_cannot_replay_an_admin_action(): void
    {
        $snapshot = $this->snapshotFrom($this->actingAs($this->marketplaceAdmin)->get(route('admin.subscription.show', ['id' => $this->request->id])));

        $this->actingAs($this->owner);
        $this->callAction($snapshot, 'activate')->assertForbidden();
        $this->assertSame(SubscriptionStatus::Pending, $this->request->refresh()->status);

        auth()->logout();
        $this->callAction($snapshot, 'activate')->assertRedirect(route('admin.login'));
        $this->assertSame(SubscriptionStatus::Pending, $this->request->refresh()->status);
    }

    public function test_the_admin_can_still_press_the_button(): void
    {
        $snapshot = $this->snapshotFrom($this->actingAs($this->marketplaceAdmin)->get(route('admin.subscription.show', ['id' => $this->request->id])));

        $this->callAction($snapshot, 'activate')->assertOk();
        $this->assertSame(SubscriptionStatus::Active, $this->request->refresh()->status);
    }

    private function snapshotFrom(TestResponse $page): string
    {
        $page->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', (string) $page->getContent(), $match);
        $this->assertNotEmpty($match, 'No Livewire snapshot on the page.');

        return html_entity_decode($match[1], ENT_QUOTES);
    }

    private function callAction(string $snapshot, string $method): TestResponse
    {
        return $this->withHeaders(['X-Livewire' => '1'])->postJson(app(HandleRequests::class)->getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => (object) [],
                'calls' => [['path' => '', 'method' => $method, 'params' => []]],
            ]],
        ]);
    }
}
