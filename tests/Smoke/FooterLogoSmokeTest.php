<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Setting\Data\BusinessSettingsData;
use App\Actions\Setting\Data\PictureChange;
use App\Actions\Setting\SaveBusinessSettingsAction;
use App\Enums\UserRole;
use App\Models\BusinessSetting;
use App\Models\User;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Support\BrandImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Setting\Livewire\BusinessSettingsForm;
use RuntimeException;
use Tests\Smoke\Concerns\MakesPictures;
use Tests\TestCase;

/**
 * Admin → Business settings → Footer logo: the website footer only, and the
 * main logo there when it is empty.
 *
 *   php artisan test --filter=FooterLogoSmokeTest
 */
final class FooterLogoSmokeTest extends TestCase
{
    use MakesPictures;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::query()->create([
            'name' => 'Smoke Admin', 'email' => 'a@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
    }

    private function form(): Testable
    {
        return Livewire::actingAs($this->admin)->test(BusinessSettingsForm::class)->set('form.business_name', 'Zoone Market');
    }

    private function png(string $name = 'logo.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 200, 60);
    }

    private function row(): BusinessSetting
    {
        return BusinessSetting::query()->sole();
    }

    /** @return array{0: string, 1: string} the logo in the header and in the footer */
    private function logos(): array
    {
        auth()->logout();
        $html = (string) $this->get(route('customer.home'))->assertOk()->getContent();
        $src = function (string $from, string $to) use ($html): string {
            $this->assertSame(1, preg_match('#<'.$from.'.*?class="brand-logo[^"]*">.*?<img src="([^"]+)".*?</'.$to.'>#s', $html, $match));

            return html_entity_decode($match[1]);
        };

        return [$src('header class="header"', 'header'), $src('footer class="footer"', 'footer')];
    }

    public function test_without_a_footer_logo_the_footer_shows_the_main_logo(): void
    {
        $bundled = asset(BrandImages::BUNDLED_LOGO);
        $this->assertSame([$bundled, $bundled], $this->logos());
        $this->get(route('customer.brand.footer-logo'))->assertRedirect($bundled);

        $this->form()->set('logo', $this->png())->call('submit')->assertHasNoErrors();

        $logo = BrandImages::logoUrl();
        $this->assertSame([$logo, $logo], $this->logos());
        $this->get(route('customer.brand.footer-logo'))->assertRedirect($logo);
    }

    public function test_a_footer_logo_shows_in_the_footer_only(): void
    {
        $this->form()->assertSeeInOrder(['Logo', 'Footer logo', 'Favicon'])
            ->set('logo', $this->png())->set('footerLogo', $this->upload('white.webp', $this->bytesOf($this->detailed(300, 90), 'webp')))
            ->assertHasNoErrors()->call('submit')->assertHasNoErrors()->assertRedirect(route('admin.setting.business'));

        $row = $this->row();
        $this->assertMatchesRegularExpression('#\Abranding/[A-Za-z0-9]{40}\.(png|jpg|webp)\z#', $row->footer_logo_path);
        $this->assertNotSame($row->logo_path, $row->footer_logo_path);
        $this->assertSame([BrandImages::logoUrl(), BrandImages::footerLogoUrl()], $this->logos());
        $this->assertStringContainsString('/brand/footer-logo?v=', BrandImages::footerLogoUrl());

        foreach ([route('admin.login'), route('seller.login'), url('/no-such-page')] as $page) {
            $this->get($page)->assertSee(BrandImages::logoUrl(), false)->assertDontSee('brand/footer-logo', false);
        }

        $this->form()->set('form.maintenance_enabled', true)->call('submit')->assertHasNoErrors();
        auth()->logout();
        $this->get(route('customer.home'))->assertStatus(503)
            ->assertSee(BrandImages::logoUrl(), false)->assertDontSee('brand/footer-logo', false);
    }

    public function test_the_route_serves_only_the_file_in_the_settings_row(): void
    {
        $this->form()->set('logo', $this->png())->set('footerLogo', $this->png())->call('submit')->assertHasNoErrors();
        auth()->logout();
        $file = Storage::disk('local')->get($this->row()->footer_logo_path);

        $kept = $this->get(BrandImages::footerLogoUrl())->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($file, $kept->streamedContent());
        $this->assertStringContainsString('immutable', (string) $kept->headers->get('Cache-Control'));

        $other = $this->get(route('customer.brand.footer-logo', ['path' => $this->row()->logo_path, 'v' => '../../.env']))->assertOk();
        $this->assertSame($file, $other->streamedContent());
        $this->assertStringContainsString('no-cache', (string) $other->headers->get('Cache-Control'));

        // A lost file shows the main logo, not a broken picture.
        Storage::disk('local')->delete($this->row()->footer_logo_path);
        $this->get(BrandImages::footerLogoUrl())->assertRedirect(BrandImages::logoUrl());
    }

    public function test_replace_and_remove_delete_only_the_old_footer_logo(): void
    {
        $this->form()->set('logo', $this->png())->set('footerLogo', $this->png())->call('submit')->assertHasNoErrors();
        ['logo_path' => $logo, 'footer_logo_path' => $first] = $this->row()->only(['logo_path', 'footer_logo_path']);
        $oldUrl = BrandImages::footerLogoUrl();

        $this->form()->set('removeImages.footerLogo', true)->set('footerLogo', $this->png('new.png'))
            ->assertSet('removeImages.footerLogo', false)->call('submit')->assertHasNoErrors();
        $second = $this->row()->footer_logo_path;
        $this->assertNotSame($oldUrl, BrandImages::footerLogoUrl());
        $this->assertEqualsCanonicalizing([$logo, $second], Storage::disk('local')->allFiles('branding'));

        // A save without touching the pictures keeps both.
        $this->form()->call('submit')->assertHasNoErrors();
        $this->assertSame([$logo, $second], array_values($this->row()->only(['logo_path', 'footer_logo_path'])));

        $this->form()->assertSeeHtml("wire:click=\"\$set('removeImages.footerLogo', true)\"")
            ->set('removeImages.footerLogo', true)->assertSee('Will be removed when you save.')
            ->call('submit')->assertHasNoErrors();
        $this->assertNull($this->row()->footer_logo_path);
        $this->assertSame([$logo], Storage::disk('local')->allFiles('branding'));
        $this->assertSame([BrandImages::logoUrl(), BrandImages::logoUrl()], $this->logos());
        $this->assertNotContains($first, Storage::disk('local')->allFiles());
    }

    public function test_a_bad_file_is_refused_on_its_own_field_and_changes_nothing(): void
    {
        $this->form()->set('footerLogo', $this->png())->call('submit')->assertHasNoErrors();
        $old = $this->row()->footer_logo_path;

        $bad = [
            'The footer logo must be an image.' => UploadedFile::fake()->create('logo.pdf', 20, 'application/pdf'),
            'The footer logo must be a PNG, JPG or WebP file.' => $this->upload('logo.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')),
            'The footer logo must be 10 MB or smaller.' => $this->png()->size(10241),
            'too large to process' => $this->upload('bomb.png', $this->pngClaiming(30000, 30000)),
            'damaged' => $this->upload('bad.jpg', $this->jpgClaiming(400, 400)),
        ];

        foreach ($bad as $message => $file) {
            $this->form()->set('logo', $this->png())->set('footerLogo', $file)->call('submit')
                ->assertHasErrors('footerLogo')->assertHasNoErrors(['logo', 'favicon'])->assertSee($message)
                ->assertDispatched('crud-focus-invalid', field: 'footerLogo')->assertNoRedirect();
            $this->assertSame([$old], Storage::disk('local')->allFiles('branding'), $message);
        }

        $this->form()->set('footerLogo', UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml'))
            ->call('submit')->assertHasErrors('footerLogo');
        $this->assertSame($old, $this->row()->footer_logo_path);
    }

    public function test_a_failed_save_leaves_no_new_file_and_keeps_the_old_one(): void
    {
        $this->form()->set('logo', $this->png())->set('footerLogo', $this->png())->call('submit')->assertHasNoErrors();
        $files = Storage::disk('local')->allFiles('branding');
        BusinessSetting::saving(fn () => throw new RuntimeException('The database is away.'));

        try {
            app(SaveBusinessSettingsAction::class)->handle(
                BusinessSettingsData::fromArray(BusinessSetting::DEFAULTS), $this->png(), footerLogo: new PictureChange($this->png()));
            $this->fail('The save should have failed.');
        } catch (RuntimeException $e) {
            $this->assertSame('The database is away.', $e->getMessage());
        }

        $this->assertSame($files, Storage::disk('local')->allFiles('branding'));
    }

    public function test_a_row_cached_before_the_column_existed_still_shows_the_logo(): void
    {
        $this->form()->set('logo', $this->png())->call('submit')->assertHasNoErrors();
        $before = array_diff_key($this->row()->getAttributes(), ['footer_logo_path' => true]);
        app(BusinessSettingRepositoryContract::class)->forget();
        Cache::forever('business_settings.row', $before);

        $this->assertSame([BrandImages::logoUrl(), BrandImages::logoUrl()], $this->logos());
        $this->get(route('customer.brand.footer-logo'))->assertRedirect(BrandImages::logoUrl());
        $this->actingAs($this->admin)->get(route('admin.setting.business'))->assertOk()->assertSee('Footer logo');
    }

    public function test_a_large_stored_footer_logo_is_reduced_with_the_others(): void
    {
        $large = 'branding/OldFooterLogo.png';
        Storage::disk('local')->put($large, $this->bytesOf($this->detailed(1400, 700), 'png', 0));
        BusinessSetting::query()->create(['business_name' => 'Zoone Market', 'footer_logo_path' => $large]);

        $this->artisan('pictures:reduce-stored', ['--force' => true])->assertSuccessful();

        $path = $this->row()->footer_logo_path;
        $this->assertNotSame($large, $path);
        $this->assertLessThan(1_000_000, Storage::disk('local')->size($path));
        Storage::disk('local')->assertMissing($large);
    }
}
