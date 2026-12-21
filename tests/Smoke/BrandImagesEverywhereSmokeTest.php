<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Setting\Data\BusinessSettingsData;
use App\Actions\Setting\SaveBusinessSettingsAction;
use App\Enums\UserRole;
use App\Models\BusinessSetting;
use App\Models\User;
use App\Support\BrandImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The logo and favicon from Business settings reach every surface, and a new
 * upload has a new address.
 *
 *   php artisan test --testsuite=Smoke --filter=BrandImagesEverywhereSmokeTest
 */
final class BrandImagesEverywhereSmokeTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<string, mixed>  $overrides */
    private function upload(array $overrides = []): void
    {
        app(SaveBusinessSettingsAction::class)->handle(
            BusinessSettingsData::fromArray([...BusinessSetting::DEFAULTS, ...$overrides]),
            UploadedFile::fake()->image('logo.png', 200, 60),
            favicon: UploadedFile::fake()->image('icon.png', 64, 64),
        );
    }

    /** @return list<string> */
    private function pages(): array
    {
        return [route('customer.home'), route('customer.login'), route('seller.login'), route('seller.register'), route('admin.login'), url('/no-such-page')];
    }

    public function test_the_bundled_images_show_until_there_is_an_upload(): void
    {
        foreach ($this->pages() as $page) {
            $this->get($page)->assertSee(asset(BrandImages::BUNDLED_FAVICON), false);
        }

        $this->get('/favicon.ico')->assertRedirect(asset(BrandImages::BUNDLED_FAVICON));
        $this->get(route('admin.login'))->assertSee(asset(BrandImages::BUNDLED_LOGO), false);
    }

    public function test_an_upload_replaces_the_logo_and_every_icon_on_every_surface(): void
    {
        Storage::fake('local');
        $this->upload();

        foreach ($this->pages() as $page) {
            $this->get($page)
                ->assertSee(BrandImages::logoUrl(), false)
                ->assertSee(BrandImages::faviconUrl(), false)
                ->assertDontSee('assets/brand/zoone-one-icon', false);
        }

        $admin = User::query()->create([
            'name' => 'Smoke Admin', 'email' => 'a@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
        $this->actingAs($admin)->get(route('admin.setting.business'))->assertOk()
            ->assertSee(BrandImages::logoUrl(), false)
            ->assertDontSee('assets/brand/zoone-one-', false);
    }

    public function test_a_new_upload_has_a_new_address_and_only_that_one_is_kept_by_browsers(): void
    {
        Storage::fake('local');
        $this->upload();
        $old = [BrandImages::logoUrl(), BrandImages::faviconUrl()];

        $this->upload();
        $new = [BrandImages::logoUrl(), BrandImages::faviconUrl()];

        foreach ($new as $i => $url) {
            $this->assertNotSame($old[$i], $url);
            $this->assertStringContainsString('immutable', (string) $this->get($url)->assertOk()->headers->get('Cache-Control'));
            $this->assertStringContainsString('no-cache', (string) $this->get($old[$i])->assertOk()->headers->get('Cache-Control'));
        }
    }

    public function test_the_favicon_is_served_while_the_storefront_is_under_maintenance(): void
    {
        Storage::fake('local');
        $this->upload(['maintenance_enabled' => true]);

        $this->get(route('customer.home'))->assertStatus(503)->assertSee(BrandImages::faviconUrl(), false);
        $this->get(BrandImages::faviconUrl())->assertOk();
        $this->get('/favicon.ico')->assertRedirect(BrandImages::faviconUrl());
    }
}
