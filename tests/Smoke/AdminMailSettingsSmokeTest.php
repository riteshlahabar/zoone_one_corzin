<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Setting\Data\MailSettingsData;
use App\Actions\Setting\SaveMailSettingsAction;
use App\Actions\Setting\SendTestMailAction;
use App\Enums\UserRole;
use App\Exceptions\MailBlockedException;
use App\Mail\MailConfigurator;
use App\Mail\TestMail;
use App\Models\MailSetting;
use App\Models\User;
use App\Repositories\Contracts\MailSettingRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Modules\Admin\Setting\Livewire\MailSettingsForm;
use Tests\TestCase;

/**
 * The SMTP account the marketplace sends from, and the panel screen that owns
 * it.
 *
 *   php artisan test --testsuite=Smoke
 *
 * The two properties worth a test here are that the secret is encrypted at
 * rest and that it never reaches the browser. Everything the email OTP login
 * does rests on this row, so a password leaking out of it is an auth problem,
 * not a settings problem.
 */
final class AdminMailSettingsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Smoke Admin',
            'email' => 'smoke-admin@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_a_guest_is_sent_to_the_admin_login(): void
    {
        $this->get(route('admin.setting.mail'))->assertRedirect(route('admin.login'));
    }

    public function test_a_customer_cannot_reach_the_mail_screen(): void
    {
        $customer = User::query()->create([
            'name' => 'Smoke Shopper',
            'email' => 'shopper@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        // EnsureAdmin refuses rather than redirects a signed-in non-admin: a
        // redirect to /admin/login would invite them to try credentials.
        $this->actingAs($customer)->get(route('admin.setting.mail'))->assertForbidden();
    }

    public function test_an_admin_sees_the_screen_and_the_settings_map_links_to_it(): void
    {
        $this->actingAs($this->admin)->get(route('admin.setting.mail'))->assertOk();

        $this->actingAs($this->admin)
            ->get(route('admin.setting.index'))
            ->assertOk()
            ->assertSee(route('admin.setting.mail'), escape: false);
    }

    public function test_saving_stores_the_password_encrypted_and_not_in_the_clear(): void
    {
        app(SaveMailSettingsAction::class)->handle(MailSettingsData::fromArray([
            'host' => 'smtp.zoho.in',
            'port' => '587',
            'encryption' => 'tls',
            'username' => 'noreply@zooneone.test',
            'password' => 'super-secret-app-password',
            'fromAddress' => 'NoReply@ZooneOne.test',
            'fromName' => 'ZOONE ONE',
        ]));

        $row = MailSetting::query()->sole();

        // The cast reads it back...
        $this->assertSame('super-secret-app-password', $row->password);
        // ...but the column itself does not hold it.
        $raw = (string) DB::table('mail_settings')->value('password');
        $this->assertNotSame('super-secret-app-password', $raw);
        $this->assertStringNotContainsString('super-secret-app-password', $raw);

        // And the address is normalised, like every other address in the app.
        $this->assertSame('noreply@zooneone.test', $row->from_address);
        $this->assertSame('smtp', $row->mailer);
    }

    public function test_only_one_row_is_ever_written(): void
    {
        $save = app(SaveMailSettingsAction::class);

        $save->handle($this->data(['host' => 'smtp.first.test']));
        $save->handle($this->data(['host' => 'smtp.second.test']));

        $this->assertSame(1, MailSetting::query()->count());
        $this->assertSame('smtp.second.test', MailSetting::query()->sole()->host);
    }

    public function test_an_edit_that_omits_the_password_keeps_the_stored_one(): void
    {
        $save = app(SaveMailSettingsAction::class);

        $save->handle($this->data(['password' => 'first-password']));

        // Exactly what the form submits when the operator only changed the
        // port: no password key at all.
        $save->handle(MailSettingsData::fromArray([
            'host' => 'smtp.zoho.in',
            'port' => '465',
            'encryption' => 'ssl',
            'username' => 'noreply@zooneone.test',
            'password' => null,
            'fromAddress' => 'noreply@zooneone.test',
            'fromName' => 'ZOONE ONE',
        ]));

        $row = MailSetting::query()->sole();

        $this->assertSame(465, $row->port);
        $this->assertSame('first-password', $row->password);
    }

    public function test_an_empty_password_clears_it_on_purpose(): void
    {
        $save = app(SaveMailSettingsAction::class);

        $save->handle($this->data(['password' => 'first-password']));
        $save->handle($this->data(['password' => '']));

        $this->assertNull(MailSetting::query()->sole()->password);
    }

    public function test_the_form_never_renders_the_stored_password(): void
    {
        app(SaveMailSettingsAction::class)->handle($this->data(['password' => 'never-show-me']));

        Livewire::actingAs($this->admin)
            ->test(MailSettingsForm::class)
            ->assertSet('password', '')
            ->assertSet('hasStoredPassword', true)
            ->assertSet('host', 'smtp.zoho.in')
            ->assertDontSee('never-show-me');
    }

    public function test_the_form_validates_every_field_by_name(): void
    {
        Livewire::actingAs($this->admin)
            ->test(MailSettingsForm::class)
            ->set('host', '')
            ->set('port', '70000')
            ->set('encryption', 'rot13')
            ->set('fromAddress', 'not-an-address')
            ->set('fromName', '')
            ->call('save')
            ->assertHasErrors(['host', 'port', 'encryption', 'fromAddress', 'fromName']);
    }

    public function test_a_host_that_is_not_a_server_name_is_refused_with_a_message(): void
    {
        $form = Livewire::actingAs($this->admin)->test(MailSettingsForm::class)
            ->set('fromAddress', 'noreply@zooneone.test')->set('fromName', 'ZOONE ONE');

        foreach (['bad host!', 'https://smtp.zoho.in', 'smtp.zoho.in:587', 'smtp..in'] as $bad) {
            $form->set('host', $bad)->call('save')
                ->assertHasErrors('host')
                ->assertSee('Enter only the server name')
                ->assertDispatched('crud-focus-invalid', field: 'host');
        }
        $this->assertSame(0, MailSetting::query()->count());

        foreach (['127.0.0.1', 'localhost', ' smtp.zoho.in '] as $good) {
            $form->set('host', $good)->call('save')->assertHasNoErrors();
        }
        $this->assertSame('smtp.zoho.in', MailSetting::query()->sole()->host);
    }

    public function test_the_saved_row_becomes_the_live_mail_config(): void
    {
        app(SaveMailSettingsAction::class)->handle($this->data([
            'host' => 'smtp.zoho.in',
            'port' => '465',
            'encryption' => 'ssl',
            'password' => 'app-password',
        ]));

        app(MailSettingRepositoryContract::class)->forget();
        app(MailConfigurator::class)->apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.zoho.in', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('app-password', config('mail.mailers.smtp.password'));
        $this->assertSame('noreply@zooneone.test', config('mail.from.address'));
    }

    public function test_no_row_leaves_the_environment_alone(): void
    {
        $before = config('mail.default');

        app(MailConfigurator::class)->apply();

        $this->assertSame($before, config('mail.default'));
    }

    public function test_a_test_send_is_refused_before_anything_is_saved(): void
    {
        $this->expectException(MailBlockedException::class);

        app(SendTestMailAction::class)->handle('someone@zooneone.test');
    }

    public function test_a_test_send_goes_out_once_settings_exist(): void
    {
        Mail::fake();

        app(SaveMailSettingsAction::class)->handle($this->data([]));
        app(MailSettingRepositoryContract::class)->forget();

        app(SendTestMailAction::class)->handle('someone@zooneone.test');

        Mail::assertSent(TestMail::class, fn (TestMail $mail): bool => $mail->hasTo('someone@zooneone.test'));
    }

    /** @param  array<string, mixed>  $overrides */
    private function data(array $overrides): MailSettingsData
    {
        return MailSettingsData::fromArray(array_merge([
            'host' => 'smtp.zoho.in',
            'port' => '587',
            'encryption' => 'tls',
            'username' => 'noreply@zooneone.test',
            'password' => 'app-password',
            'fromAddress' => 'noreply@zooneone.test',
            'fromName' => 'ZOONE ONE',
        ], $overrides));
    }
}
