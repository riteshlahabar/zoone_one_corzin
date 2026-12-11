<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Banner\Data\HomeBannerData;
use App\Actions\Banner\SaveHomeBannerAction;
use App\Enums\HomeBannerLinkType;
use App\Enums\UserRole;
use App\Models\HomeBanner;
use App\Models\User;
use App\Support\IstDate;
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
    private function banner(array $values = []): HomeBanner
    {
        return app(SaveHomeBannerAction::class)->handle(
            HomeBannerData::fromArray(['link_type' => 'none', 'sort_order' => '1', 'is_active' => true, ...$values]),
            UploadedFile::fake()->image('b.jpg', 400, 300),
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
            ->set('form.title', 'Fresh deals')
            ->set('form.link_type', 'store')
            ->set('form.link_target_id', (string) $this->store->id)
            ->set('form.sort_order', '2')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.banner.index'));

        $banner = HomeBanner::query()->sole();
        $this->assertSame(HomeBannerLinkType::Store, $banner->link_type);
        $this->assertMatchesRegularExpression('#^banners/[a-f0-9]{32}\.png$#', $banner->image_path);
        Storage::disk('public')->assertExists($banner->image_path);
    }

    public function test_the_form_validates_image_and_link(): void
    {
        $form = Livewire::actingAs($this->admin())->test(HomeBannerForm::class);

        $form->set('form.sort_order', '')->call('submit')
            ->assertHasErrors(['form.image' => 'required', 'form.sort_order' => 'required'])
            ->assertDispatched('crud-focus-invalid', field: 'image');

        $form->set('form.image', UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'))->call('submit')
            ->assertHasErrors('form.image')->assertSee('The banner must be an image.');
        $form->set('form.image', UploadedFile::fake()->image('big.jpg')->size(3000))->call('submit')
            ->assertSee('The banner image must be 2 MB or smaller.');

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

    public function test_hero_shows_active_in_date_banners_in_order_with_links(): void
    {
        $this->buildApprovedStore('hero');
        $now = IstDate::now();

        $second = $this->banner(['title' => 'Second', 'sort_order' => '2', 'link_type' => 'url', 'link_url' => '/offers']);
        $first = $this->banner(['title' => 'First', 'sort_order' => '1', 'link_type' => 'store', 'link_target_id' => (string) $this->store->id]);
        $off = $this->banner(['title' => 'Switched off', 'is_active' => false]);
        $future = $this->banner(['title' => 'Future', 'starts_at' => $now->addDay()->format('Y-m-d H:i')]);
        $past = $this->banner(['title' => 'Ended', 'ends_at' => $now->subHour()->format('Y-m-d H:i')]);

        $html = (string) $this->get(route('customer.home'))->assertOk()->getContent();

        $firstAt = strpos($html, Storage::disk('public')->url($first->image_path));
        $secondAt = strpos($html, Storage::disk('public')->url($second->image_path));
        $this->assertNotFalse($firstAt);
        $this->assertNotFalse($secondAt);
        $this->assertLessThan($secondAt, $firstAt);
        $this->assertStringContainsString('href="'.route('customer.store', ['id' => $this->store->id]).'"', $html);
        $this->assertStringContainsString('href="/offers"', $html);
        foreach ([$off, $future, $past] as $hidden) {
            $this->assertStringNotContainsString($hidden->image_path, $html);
        }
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
        $banner = $this->banner(['title' => 'Old']);
        $old = $banner->image_path;
        $this->get(route('customer.home'))->assertSee(Storage::disk('public')->url($old), false);

        Livewire::actingAs($this->admin())->test(HomeBannerForm::class, ['id' => $banner->id])
            // A saved image is locked: Replace, never Upload, and no remove control.
            ->assertSeeHtml('<span data-upload-label>Replace</span>')
            ->assertDontSeeHtml('<span data-upload-label>Upload</span>')
            ->assertDontSee('Remove image')
            ->set('form.image', UploadedFile::fake()->image('new.webp', 1200, 900))
            ->call('submit')->assertHasNoErrors();

        $banner->refresh();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($banner->image_path);
        $this->get(route('customer.home'))->assertSee(Storage::disk('public')->url($banner->image_path), false);

        Livewire::actingAs($this->admin())->test(HomeBannerList::class)
            ->call('rowAction', 'delete', $banner->id);

        $this->assertDatabaseCount('home_banners', 0);
        Storage::disk('public')->assertMissing($banner->image_path);
        $this->get(route('customer.home'))->assertDontSee('/uploads/banners/', false);
    }

    public function test_import_updates_by_id_and_needs_an_image_for_new_rows(): void
    {
        $banner = $this->banner(['title' => 'Before']);
        $csv = "id,image_path,title,link_type,link_target_id,link_url,sort_order,active,starts_at,ends_at\n"
            ."{$banner->id},—,After,Custom URL,—,/offers,5,Yes,—,—\n"
            .",{$banner->image_path},Copy,none,,,6,No,25-12-2026 09:00,\n";

        Livewire::actingAs($this->admin())->test(HomeBannerList::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('b.csv', $csv))
            ->call('import')->assertSet('importErrors', []);

        $banner->refresh();
        $this->assertSame('After', $banner->title);
        $this->assertSame('/offers', $banner->link_url);
        $copy = HomeBanner::query()->where('title', 'Copy')->sole();
        $this->assertNotSame($banner->image_path, $copy->image_path);
        Storage::disk('public')->assertExists($copy->image_path);
        $this->assertSame('25-12-2026 09:00', IstDate::dateTime($copy->starts_at));

        $bad = "id,image_path,title,link_type,link_target_id,link_url,sort_order,active,starts_at,ends_at\n"
            .",../.env,New,none,,,1,Yes,,\n";
        $errors = Livewire::actingAs($this->admin())->test(HomeBannerList::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('b.csv', $bad))
            ->call('import')
            ->get('importErrors');
        $this->assertSame('image_path', $errors[0]['field']);
        $this->assertStringContainsString('New banners need image_path naming an existing banners/ file.', $errors[0]['message']);
        $this->assertDatabaseCount('home_banners', 2);
    }
}
