<?php

declare(strict_types=1);

namespace Tests\Smoke\WhatsApp;

use App\Actions\WhatsApp\QueueWhatsAppMessageAction;
use App\Enums\UserRole;
use App\Models\BusinessSetting;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageSettingRepositoryContract;
use App\WhatsApp\Messages\MessageType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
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

    public function test_the_editor_offers_each_field_of_the_message_and_a_preview(): void
    {
        BusinessSetting::query()->updateOrCreate([], ['business_name' => 'Zoone"><script>alert(1)</script>']);
        $this->actingAs($this->admin);

        $page = Livewire::test(WhatsAppMessages::class)
            ->assertDontSee('data-wa-field', false)
            ->call('edit', 'seller_new_order')
            ->assertSet('body', 'New order {order_no} from {customer_name}. Total {amount}. Open it here: {link}')
            ->assertSeeInOrder(['Customer name', '{customer_name}', 'Shop name', '{shop_name}', 'Order number', '{order_no}', 'Link', '{link}'])
            ->assertSee('data-wa-preview', false)
            ->assertDontSee('data-wa-field="cancelled_by"', false)
            ->call('edit', 'table_booking_cancelled')
            ->assertSee('data-wa-field="cancelled_by"', false)
            ->assertDontSee('data-wa-field="order_no"', false);

        $this->assertStringContainsString('Zoone', $page->html(), 'the preview says who cancelled');
        $this->assertStringNotContainsString('<script>alert(1)', $page->html());
    }

    public function test_a_wrong_field_is_named_with_the_one_probably_meant(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(WhatsAppMessages::class)
            ->call('edit', 'seller_new_order')
            ->set('body', 'Order {order_no} from {custmer_name}, {otp}')
            ->call('save')
            ->assertHasErrors('body')
            ->assertSee('This message has no field {custmer_name}. Did you mean {customer_name}?')
            ->assertSee('This message has no field {otp}. Use only the fields under the text box.')
            ->call('useDefault')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse(app(WhatsAppMessageSettingRepositoryContract::class)->hasCustomText(MessageType::SellerNewOrder));
    }

    public function test_a_text_with_the_old_names_is_shown_with_the_clear_ones_and_still_saves(): void
    {
        $this->actingAs($this->admin);
        $settings = app(WhatsAppMessageSettingRepositoryContract::class);
        $settings->save(MessageType::SellerOrderCancelled, true, '{name}, {order_no} at {shop} stopped by {by}');

        // On and off keeps the text as it was typed.
        Livewire::test(WhatsAppMessages::class)
            ->assertSee('{shop_name}, {order_no} at {shop_name} stopped by {cancelled_by}')
            ->call('toggle', 'seller_order_cancelled')
            ->call('toggle', 'seller_order_cancelled');
        $this->assertSame('{name}, {order_no} at {shop} stopped by {by}', $settings->textFor(MessageType::SellerOrderCancelled));

        Livewire::test(WhatsAppMessages::class)
            ->call('edit', 'seller_order_cancelled')
            ->assertSet('body', '{shop_name}, {order_no} at {shop_name} stopped by {cancelled_by}')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('{shop_name}, {order_no} at {shop_name} stopped by {cancelled_by}', $settings->textFor(MessageType::SellerOrderCancelled));

        // As long as a text may be: the clear names would not fit, so it opens and saves as it is.
        $long = '{name} '.str_repeat('x', MessageType::MAX_LENGTH - 7);
        $settings->save(MessageType::OrderPlaced, true, $long);
        Livewire::test(WhatsAppMessages::class)->call('edit', 'order_placed')->assertSet('body', $long)->call('save')->assertHasNoErrors();
        $this->assertSame($long, $settings->textFor(MessageType::OrderPlaced));
    }

    /** A button press is its own request, so the messages component is replayed there by someone who is not an admin. */
    public function test_only_an_admin_can_press_its_buttons(): void
    {
        $page = (string) $this->actingAs($this->admin)->get(route('admin.setting.whatsapp'))->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $page, $found);
        $snapshot = collect($found[1])->map(fn (string $raw): string => html_entity_decode($raw, ENT_QUOTES))
            ->first(fn (string $json): bool => json_decode($json, true)['memo']['name'] === 'admin.whatsapp-messages');
        $press = fn () => $this->withHeaders(['X-Livewire' => '1'])->postJson(app(HandleRequests::class)->getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => [['path' => '', 'method' => 'toggle', 'params' => ['order_placed']]]]],
        ]);

        $this->actingAs(User::query()->create([
            'name' => 'S', 'email' => 'wa-s@zooneone.test', 'password' => 'password', 'role' => UserRole::Seller, 'is_active' => true,
        ]));
        $press()->assertForbidden();
        auth()->logout();
        $press()->assertRedirect(route('admin.login'));
        $this->assertTrue(app(WhatsAppMessageSettingRepositoryContract::class)->isEnabled(MessageType::OrderPlaced));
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
