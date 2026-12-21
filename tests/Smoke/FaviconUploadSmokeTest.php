<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\BusinessSetting;
use App\Models\User;
use App\Support\BrandImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Admin\Setting\Livewire\BusinessSettingsForm;
use Tests\Smoke\Concerns\MakesPictures;
use Tests\TestCase;

/**
 * Admin → Business settings → Favicon: a PNG or JPG of any shape becomes one
 * square PNG, and a file that cannot be read leaves the old icon in place.
 *
 *   php artisan test --filter=FaviconUploadSmokeTest
 */
final class FaviconUploadSmokeTest extends TestCase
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

    private function choose(UploadedFile $file): Testable
    {
        return Livewire::actingAs($this->admin)->test(BusinessSettingsForm::class)
            ->set('form.business_name', 'Zoone Market')->set('favicon', $file);
    }

    private function saved(): string
    {
        return (string) BusinessSetting::query()->sole()->favicon_path;
    }

    public function test_a_wide_jpeg_becomes_a_square_png_padded_with_white(): void
    {
        $photo = imagecreatetruecolor(1600, 800);
        imagefill($photo, 0, 0, 0x0000E0);
        $this->choose($this->upload('icon.jpeg', $this->bytesOf($photo, 'jpg')))
            ->assertHasNoErrors()->assertSee('New image')
            ->call('submit')->assertHasNoErrors()->assertRedirect();

        $path = $this->saved();
        $this->assertMatchesRegularExpression('#\Abranding/[A-Za-z0-9]{40}\.png\z#', $path);
        $icon = imagecreatefromstring((string) Storage::disk('local')->get($path));
        $this->assertSame([192, 192], [imagesx($icon), imagesy($icon)]);
        $this->assertSame(0xFFFFFF, imagecolorat($icon, 96, 10));
        $this->assertGreaterThan(200, imagecolorat($icon, 2, 96) & 0xFF);
        $this->assertLessThan(20, imagecolorat($icon, 2, 96) >> 16);

        $this->get(BrandImages::faviconUrl())->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_a_transparent_png_stays_transparent_and_a_new_icon_deletes_the_old_file(): void
    {
        $logo = imagecreatetruecolor(300, 600);
        imagealphablending($logo, false);
        imagesavealpha($logo, true);
        imagefill($logo, 0, 0, 0x7F000000);
        imagefilledrectangle($logo, 100, 200, 200, 400, 0x00E000);
        $this->choose($this->upload('icon.png', $this->bytesOf($logo, 'png')))->call('submit')->assertHasNoErrors();

        $old = $this->saved();
        $icon = imagecreatefromstring((string) Storage::disk('local')->get($old));
        $this->assertSame([192, 192], [imagesx($icon), imagesy($icon)]);
        $this->assertSame(127, imagecolorat($icon, 2, 2) >> 24);
        $this->assertSame(0x00E000, imagecolorat($icon, 96, 96));

        $this->choose(UploadedFile::fake()->image('tiny.png', 24, 24))->call('submit')->assertHasNoErrors();
        Storage::disk('local')->assertMissing($old);
        $this->assertSame([24, 24], array_slice((array) getimagesizefromstring((string) Storage::disk('local')->get($this->saved())), 0, 2));
    }

    public function test_an_unreadable_picture_shows_on_the_field_and_keeps_the_old_icon(): void
    {
        $this->choose(UploadedFile::fake()->image('icon.png', 64, 64))->call('submit')->assertHasNoErrors();
        $old = $this->saved();

        $bad = [
            'damaged' => $this->upload('bad.jpg', $this->jpgClaiming(400, 400)),
            'too large to process' => $this->upload('bomb.png', $this->pngClaiming(30000, 30000)),
            'must be a PNG or JPG file' => $this->upload('icon.webp', $this->bytesOf($this->detailed(64, 64), 'webp')),
            'at least 16 pixels' => UploadedFile::fake()->image('dot.png', 8, 8),
        ];

        foreach ($bad as $message => $file) {
            // A new logo in the same save must not be left behind either.
            $this->choose($file)->set('logo', UploadedFile::fake()->image('logo.png', 200, 60))
                ->call('submit')->assertHasErrors('favicon')->assertSee($message)->assertNoRedirect();
            $this->assertSame($old, $this->saved());
            $this->assertSame([$old], Storage::disk('local')->allFiles('branding'));
        }
    }
}
