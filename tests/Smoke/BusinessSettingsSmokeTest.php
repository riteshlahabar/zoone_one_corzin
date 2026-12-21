<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Setting\Data\BusinessSettingsData;
use App\Actions\Setting\SaveBusinessSettingsAction;
use App\Enums\UserRole;
use App\Models\BusinessSetting;
use App\Models\User;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Setting\Livewire\BusinessSettingsForm;
use Tests\TestCase;

/**
 * Admin → Business settings and where the storefront reads them: header and
 * footer, Help & Support, the seller signup switch and the maintenance page.
 *
 *   php artisan test --testsuite=Smoke --filter=BusinessSettingsSmokeTest
 */
final class BusinessSettingsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserRole $role, string $email): User
    {
        return User::query()->create([
            'name' => 'Smoke '.$role->name, 'email' => $email, 'password' => 'password',
            'role' => $role, 'is_active' => true,
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function save(array $overrides = []): BusinessSetting
    {
        return app(SaveBusinessSettingsAction::class)->handle(BusinessSettingsData::fromArray([
            ...BusinessSetting::DEFAULTS,
            ...$overrides,
        ]));
    }

    public function test_defaults_apply_with_no_row(): void
    {
        $s = app(BusinessSettingRepositoryContract::class)->current();

        $this->assertSame('ZOONE ONE', $s->business_name);
        $this->assertTrue($s->seller_signup_enabled);
        $this->assertFalse($s->maintenance_enabled);
        $this->assertSame([], $s->socialLinks());
    }

    public function test_the_screen_is_gated(): void
    {
        $this->get(route('admin.setting.business'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->user(UserRole::Seller, 's@zooneone.test'))
            ->get(route('admin.setting.business'))->assertForbidden();
        $this->actingAs($this->user(UserRole::Admin, 'a@zooneone.test'))
            ->get(route('admin.setting.business'))->assertOk()->assertSee('Business settings');
    }

    public function test_admin_saves_settings_and_uploads_a_logo(): void
    {
        Storage::fake('local');

        Livewire::actingAs($this->user(UserRole::Admin, 'a@zooneone.test'))->test(BusinessSettingsForm::class)
            ->assertSeeHtml('<span data-upload-label>Upload</span>')
            ->set('form.business_name', 'Zoone Market')
            ->set('form.support_email', 'help@zoone.test')
            ->set('form.support_phone', '+91 98765 43210')
            ->set('form.instagram_url', 'https://instagram.com/zoone')
            ->set('form.whatsapp_number', '+91 98765 43210')
            ->set('logo', UploadedFile::fake()->image('logo.png', 200, 60))
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.setting.business'));

        $row = BusinessSetting::query()->firstOrFail();
        $this->assertSame('Zoone Market', $row->business_name);
        $this->assertSame('919876543210', $row->whatsapp_number);
        Storage::disk('local')->assertExists($row->logo_path);
        $this->get(route('customer.brand.logo'))->assertOk();

        // A saved logo is locked: Replace, no remove; replacing deletes the old file.
        $old = $row->logo_path;
        Livewire::actingAs($this->user(UserRole::Admin, 'a2@zooneone.test'))->test(BusinessSettingsForm::class)
            ->assertSeeHtml('<span data-upload-label>Replace</span>')
            // The favicon (requirement 11.4) has no saved image yet, so its own Upload shows.
            ->assertDontSee('Remove logo')
            ->set('logo', UploadedFile::fake()->image('new.png', 200, 60))
            ->call('submit')->assertHasNoErrors();
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists((string) $row->refresh()->logo_path);
    }

    public function test_the_form_validates_each_field_and_refuses_an_svg_logo(): void
    {
        Livewire::actingAs($this->user(UserRole::Admin, 'a@zooneone.test'))->test(BusinessSettingsForm::class)
            ->set('form.business_name', '')
            ->set('form.support_email', 'not-an-email')
            ->set('form.facebook_url', 'https://evil.example/page')
            ->set('form.x_url', 'javascript:alert(1)')
            ->set('logo', UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml'))
            ->call('submit')
            ->assertHasErrors([
                'form.business_name' => 'required',
                'form.support_email' => 'email',
                'form.facebook_url' => 'regex',
                'form.x_url',
                'logo',
            ])
            ->assertDispatched('crud-focus-invalid', field: 'business_name');

        $this->assertSame(0, BusinessSetting::query()->count());
    }

    /** One bad file breaks several rules at once; the summary counts fields. */
    public function test_the_summary_counts_fields_and_each_file_shows_its_message(): void
    {
        $form = Livewire::actingAs($this->user(UserRole::Admin, 'a@zooneone.test'))->test(BusinessSettingsForm::class)
            ->set('logo', UploadedFile::fake()->create('logo.pdf', 20, 'application/pdf'))
            ->set('favicon', UploadedFile::fake()->create('favicon.pdf', 20, 'application/pdf'))
            ->call('submit')
            ->assertSee('The logo must be an image.')
            ->assertSee('The favicon must be a PNG or JPG image.');

        $this->assertGreaterThan(2, $form->errors()->count());
        $this->assertMatchesRegularExpression('/>\s*2\s+fields\s+need\s+attention/', $form->html());
    }

    public function test_the_storefront_footer_and_help_page_show_the_contact(): void
    {
        $this->save([
            'business_name' => 'Zoone Market',
            'support_email' => 'help@zoone.test',
            'support_phone' => '022 1234 5678',
            'address' => '12 MG Road, Pune',
            'youtube_url' => 'https://youtube.com/@zoone',
        ]);

        $this->get(route('customer.home'))->assertOk()
            ->assertSee('help@zoone.test')
            ->assertSee('12 MG Road, Pune')
            ->assertSee('https://youtube.com/@zoone', false)
            ->assertSee('Zoone Market. All rights reserved.');

        $this->actingAs($this->user(UserRole::Customer, 'c@zooneone.test'))
            ->get(route('customer.account.help'))->assertOk()
            ->assertSee('help@zoone.test')
            ->assertSee('022 1234 5678');
    }

    public function test_signup_off_closes_the_seller_register_screen(): void
    {
        $this->get(route('seller.register'))->assertOk()->assertSee('wire:submit="submit"', false);
        $this->get(route('customer.home'))->assertSee(route('seller.register'), false);

        $this->save(['seller_signup_enabled' => false]);

        $this->get(route('seller.register'))->assertOk()
            ->assertSee('New seller registrations are closed')
            ->assertDontSee('wire:submit="submit"', false);
        $this->get(route('customer.home'))->assertDontSee(route('seller.register'), false);
    }

    public function test_maintenance_blocks_customers_only(): void
    {
        $this->save(['maintenance_enabled' => true, 'maintenance_message' => 'Back at 6 PM.']);

        $this->get(route('customer.home'))->assertStatus(503)->assertSee('Back at 6 PM.');
        $this->get(route('customer.page', ['slug' => 'about-us']))->assertStatus(503);
        $this->get(route('seller.login'))->assertOk();
        $this->get(route('admin.login'))->assertOk();

        $admin = $this->user(UserRole::Admin, 'a@zooneone.test');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('customer.home'))->assertOk();
    }

    public function test_settings_are_cached_and_a_save_refreshes_the_cache(): void
    {
        $repo = app(BusinessSettingRepositoryContract::class);
        $this->save(['business_name' => 'First']);
        $this->assertSame('First', $repo->current()->business_name);

        // A write behind the repository's back is not seen: it is cached.
        BusinessSetting::query()->update(['business_name' => 'Sneaky']);
        $this->assertSame('First', $repo->current()->business_name);
        $repo->forget();
        $this->assertSame('Sneaky', $repo->current()->business_name);

        $this->save(['business_name' => 'Second']);
        $this->assertSame('Second', $repo->current()->business_name);
    }
}
