<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\WhatsApp\QueueWhatsAppMessageAction;
use App\Enums\UserRole;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Admin\WhatsApp\Livewire\WhatsAppConnection;
use Modules\Admin\WhatsApp\Livewire\WhatsAppLog;
use Modules\Admin\WhatsApp\Livewire\WhatsAppMessages;
use Modules\Admin\WhatsApp\Livewire\WhatsAppTestMessage;
use Tests\Smoke\WhatsApp\Concerns\FakesWhatsAppEngine;
use Tests\TestCase;

/**
 * Admin > Settings > WhatsApp: admin only, the key never on the page, QR,
 * message switches and texts, the test message limit, and Send again.
 *
 *   php artisan test --filter=AdminWhatsAppSmokeTest
 */
final class AdminWhatsAppSmokeTest extends TestCase
{
    use FakesWhatsAppEngine;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeEngine();
        $this->admin = User::query()->create([
            'name' => 'WA Admin', 'email' => 'wa-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
    }

    public function test_only_an_admin_reaches_the_page_and_the_key_is_never_shown(): void
    {
        $this->get(route('admin.setting.whatsapp'))->assertRedirect(route('admin.login'));

        $customer = User::query()->create([
            'name' => 'C', 'email' => 'wa-c@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]);
        $this->actingAs($customer)->get(route('admin.setting.whatsapp'))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.setting.whatsapp'))
            ->assertOk()
            ->assertSee('Connected')
            ->assertSee('9800000001')
            ->assertDontSee('smoke-test-key')
            ->assertDontSee('127.0.0.1:8047');
    }

    public function test_waiting_for_a_scan_shows_the_qr_image(): void
    {
        $this->engineMode = 'qr';

        $this->actingAs($this->admin);
        Livewire::test(WhatsAppConnection::class)
            ->assertSee('Waiting for QR scan')
            ->assertSee('data:image/png;base64,iVBORw0KGgo=', false)
            ->assertSee('Linked devices');
    }

    public function test_not_set_up_is_said_plainly(): void
    {
        config(['services.whatsapp.base_url' => '']);
        $this->actingAs($this->admin)->get(route('admin.setting.whatsapp'))
            ->assertOk()->assertSee('WhatsApp is off')->assertSee('Not set up');
    }

    public function test_a_message_can_be_switched_off_and_its_text_checked(): void
    {
        $this->actingAs($this->admin);
        $settings = app(WhatsAppMessageSettingRepositoryContract::class);

        Livewire::test(WhatsAppMessages::class)->call('toggle', 'order_placed');
        $this->assertFalse($settings->isEnabled(MessageType::OrderPlaced));

        Livewire::test(WhatsAppMessages::class)
            ->call('edit', 'order_accepted')
            ->set('body', 'Hi {name}, code {otp}')
            ->call('save')
            ->assertHasErrors('body')
            ->set('body', '<b>Hi</b> {name}')
            ->call('save')
            ->assertHasErrors('body')
            ->set('body', 'Hi {name}, {shop} took {order_no}.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Hi {name}, {shop} took {order_no}.', app(WhatsAppMessageSettingRepositoryContract::class)->textFor(MessageType::OrderAccepted));

        Livewire::test(WhatsAppMessages::class)->call('edit', 'not_a_type')->assertNotFound();
    }

    public function test_the_test_message_is_sent_and_rate_limited(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(WhatsAppTestMessage::class)->set('phone', '12345')->call('send')->assertHasErrors('phone');

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(WhatsAppTestMessage::class)->set('phone', '9876543210')->call('send')->assertSet('resultOk', true);
        }

        Livewire::test(WhatsAppTestMessage::class)->set('phone', '9876543210')->call('send')->assertHasErrors('phone');
        $this->assertCount(5, $this->sentToEngine);
        $this->assertSame(0, WhatsAppMessage::query()->count(), 'a test is not kept in the outbox');
    }

    public function test_the_log_hides_the_number_and_offers_send_again(): void
    {
        app(QueueWhatsAppMessageAction::class)->handle(MessageType::OrderAccepted, '9876543210', [], 'k1', 'ZO-9');
        WhatsAppMessage::query()->update(['status' => WhatsAppMessage::FAILED]);

        $this->actingAs($this->admin);
        Livewire::test(WhatsAppLog::class)
            ->assertSee('98XXXXXX10')
            ->assertDontSee('9876543210')
            ->assertSee('Send again')
            ->call('resend', WhatsAppMessage::query()->value('id'))
            ->assertSee('Put back in the queue');

        $this->assertSame(WhatsAppMessage::PENDING, WhatsAppMessage::query()->sole()->status);
    }
}
