<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Banner\Data\HomeBannerData;
use App\Actions\Banner\SaveHomeBannerAction;
use App\Enums\HomeBannerLinkType;
use App\Enums\UserRole;
use App\Models\HomeBanner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Banner\Livewire\HomeBannerForm;
use Modules\Admin\Banner\Livewire\HomeBannerList;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\TestCase;

/**
 * Admin → Home banners and the storefront hero that shows them.
 *
 *   php artisan test --testsuite=Smoke --filter=AdminHomeBannersSmokeTest
 */
final class AdminHomeBannersSmokeTest extends TestCase
{
    use BuildsASellerStore, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
    }

    private ?User $adminUser = null;

    private function admin(): User
    {
        return $this->adminUser ??= User::query()->create([
            'name' => 'Banner Admin', 'email' => 'banner-panel@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
    }

    /** @param  array<string, mixed>  $values */
    private function banner(array $values = [], bool $withMobile = false): HomeBanner
    {
        return app(SaveHomeBannerAction::class)->handle(
            HomeBannerData::fromArray(['link_type' => 'none', 'sort_order' => '1', 'is_active' => true, ...$values]),
            UploadedFile::fake()->image('b.jpg', 400, 300),
            null,
            $withMobile ? UploadedFile::fake()->image('m.jpg', 180, 320) : null,
        );
    }

    public function test_only_admins_reach_the_screens(): void
    {
        $this->get(route('admin.banner.index'))->assertRedirect(route('admin.login'));

        $seller = User::query()->create([
            'name' => 'S', 'email' => 's@zooneone.test', 'password' => 'password', 'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $this->actingAs($seller)->get(route('admin.banner.index'))->assertForbidden();
        $this->actingAs($seller)->get(route('admin.banner.create'))->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.banner.index'))->assertOk()->assertSee('Home banners');
        $this->actingAs($admin)->get(route('admin.banner.create'))->assertOk()->assertSee('Recommended 1200 × 900 px', false);
    }

    public function test_admin_creates_a_banner_linked_to_a_store(): void
    {
        $this->buildApprovedStore('banner');

        Livewire::actingAs($this->admin())->test(HomeBannerForm::class)
            ->assertSeeHtml('<span data-upload-label>Upload</span>')
            ->assertDontSeeHtml('<span data-upload-label>Replace</span>')
            ->set('form.image', UploadedFile::fake()->image('hero.png', 1200, 900))
            ->set('form.mobile_image', UploadedFile::fake()->image('hero-m.png', 720, 1280))
            ->set('form.link_type', 'store')
            ->set('form.link_target_id', (string) $this->store->id)
            ->set('form.sort_order', '2')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.banner.index'));

        $banner = HomeBanner::query()->sole();
        $this->assertSame(HomeBannerLinkType::Store, $banner->link_type);
        $this->assertMatchesRegularExpression('#^banners/[a-f0-9]{32}\.png$#', $banner->image_path);
        $this->assertMatchesRegularExpression('#^banners/[a-f0-9]{32}\.png$#', $banner->mobile_image_path);
        Storage::disk('public')->assertExists($banner->image_path);
        Storage::disk('public')->assertExists($banner->mobile_image_path);
    }

    public function test_the_form_has_no_title_schedule_or_import(): void
    {
        $this->actingAs($this->admin())->get(route('admin.banner.create'))->assertOk()
            ->assertDontSee('form.title', false)->assertDontSee('form.starts_at', false)->assertDontSee('form.ends_at', false)
            ->assertSee('form.mobile_image', false);
        $this->actingAs($this->admin())->get(route('admin.banner.index'))->assertOk()
            ->assertDontSee('importFile', false);
    }

    public function test_the_form_validates_image_and_link(): void
    {
        $form = Livewire::actingAs($this->admin())->test(HomeBannerForm::class);

        $form->set('form.sort_order', '')->call('submit')
            ->assertHasErrors(['form.image' => 'required', 'form.sort_order' => 'required'])
            ->assertDispatched('crud-focus-invalid', field: 'image');

        $form->set('form.image', UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'))->call('submit')
            ->assertHasErrors('form.image')->assertSee('The desktop banner must be an image.');
        $form->set('form.image', UploadedFile::fake()->image('big.jpg')->size(10500))->call('submit')
            ->assertSee('The desktop banner image must be 10 MB or smaller.');
        $form->set('form.mobile_image', UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'))->call('submit')
            ->assertHasErrors('form.mobile_image')->assertSee('The mobile banner must be an image.');
        $form->set('form.mobile_image', null);

        $form->set('form.link_type', 'url');
        foreach (['javascript:alert(1)', '//evil.test/x', 'ftp://x.test', 'offers'] as $bad) {
            $form->set('form.link_url', $bad)->call('submit')->assertHasErrors('form.link_url');
        }
        foreach (['/offers', 'https://example.com/sale'] as $good) {
            $form->set('form.link_url', $good)->call('submit')->assertHasNoErrors('form.link_url');
        }

        $form->set('form.link_type', 'store')->set('form.link_target_id', '999')->call('submit')
            ->assertHasErrors('form.link_target_id');
        $form->set('form.link_target_id', '')->call('submit')
            ->assertSee('Choose the store this banner opens.');
    }

    public function test_a_picture_too_small_for_the_hero_is_refused_with_both_sizes(): void
    {
        $form = Livewire::actingAs($this->admin())->test(HomeBannerForm::class)
            ->assertSee('Recommended 1080 × 810 px (4:3), at least 640 × 480 px')
            ->assertSee('Recommended 1200 × 900 px (4:3), at least 800 × 600 px')
            ->assertDontSee('720 × 1280');

        $form->set('form.image', UploadedFile::fake()->image('tiny.png', 90, 90))
            ->set('form.mobile_image', UploadedFile::fake()->image('tiny-m.png', 640, 479))
            ->call('submit')
            ->assertSee('The desktop banner must be at least 800 × 600 px, or it will look blurred. This picture is 90 × 90 px.')
            ->assertSee('The mobile banner must be at least 640 × 480 px, or it will look blurred. This picture is 640 × 479 px.')
            ->assertNoRedirect();
        $this->assertSame(0, HomeBanner::query()->count());

        $form->set('form.image', UploadedFile::fake()->image('ok.png', 800, 600))
            ->set('form.mobile_image', UploadedFile::fake()->image('ok-m.png', 640, 480))
            ->call('submit')->assertHasNoErrors();
        $this->assertSame(1, HomeBanner::query()->count());
    }

    public function test_hero_shows_active_banners_in_order_with_links_and_mobile_images(): void
    {
        $this->buildApprovedStore('hero');

        $second = $this->banner(['sort_order' => '2', 'link_type' => 'url', 'link_url' => '/offers']);
        $first = $this->banner(['sort_order' => '1', 'link_type' => 'store', 'link_target_id' => (string) $this->store->id], true);
        $off = $this->banner(['is_active' => false]);

        $html = (string) $this->get(route('customer.home'))->assertOk()->getContent();

        $firstAt = strpos($html, Storage::disk('public')->url($first->image_path));
        $secondAt = strpos($html, Storage::disk('public')->url($second->image_path));
        $this->assertNotFalse($firstAt);
        $this->assertNotFalse($secondAt);
        $this->assertLessThan($secondAt, $firstAt);
        $this->assertStringContainsString('href="'.route('customer.store', ['id' => $this->store->id]).'"', $html);
        $this->assertStringContainsString('href="/offers"', $html);
        $this->assertStringNotContainsString($off->image_path, $html);
        // Phones get the mobile image where one exists, else the desktop image.
        $this->assertStringContainsString('<source media="(max-width: 767.98px)" srcset="'.Storage::disk('public')->url($first->mobile_image_path).'">', $html);
        $this->assertSame(1, substr_count($html, '<source media="(max-width: 767.98px)"'));
        // Two banners, three slides: the third keeps the placeholder.
        $this->assertSame(1, substr_count($html, 'assets/customer/placeholder.svg" alt="City neighbourhood'));
    }

    public function test_hero_keeps_placeholders_with_no_banners(): void
    {
        $html = (string) $this->get(route('customer.home'))->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, '<div class="hero-image-frame">'));
        $this->assertStringNotContainsString('class="hero-banner-link"', $html);
        $this->assertStringNotContainsString('/uploads/banners/', $html);
    }

    public function test_replacing_and_deleting_remove_the_file_and_refresh_the_cache(): void
    {
        $banner = $this->banner([], true);
        $old = $banner->image_path;
        $oldMobile = $banner->mobile_image_path;
        $this->get(route('customer.home'))->assertSee(Storage::disk('public')->url($old), false);

        Livewire::actingAs($this->admin())->test(HomeBannerForm::class, ['id' => $banner->id])
            // The desktop image is replace-only; the mobile image can be removed.
            ->assertSeeHtml('<span data-upload-label>Replace</span>')
            ->assertDontSeeHtml('<span data-upload-label>Upload</span>')
            ->assertSeeHtml("wire:click=\"\$set('removeImages.mobile_image', true)\"")
            ->set('form.image', UploadedFile::fake()->image('new.webp', 1200, 900))
            ->set('removeImages.mobile_image', true)
            ->call('submit')->assertHasNoErrors();

        $banner->refresh();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertMissing($oldMobile);
        $this->assertNull($banner->mobile_image_path);
        Storage::disk('public')->assertExists($banner->image_path);
        $this->get(route('customer.home'))->assertSee(Storage::disk('public')->url($banner->image_path), false);

        Livewire::actingAs($this->admin())->test(HomeBannerList::class)
            ->call('rowAction', 'delete', $banner->id);

        $this->assertDatabaseCount('home_banners', 0);
        Storage::disk('public')->assertMissing($banner->image_path);
        $this->get(route('customer.home'))->assertDontSee('/uploads/banners/', false);
    }
}
