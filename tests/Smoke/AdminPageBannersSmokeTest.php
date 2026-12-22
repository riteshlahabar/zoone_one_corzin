<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Actions\Banner\SavePageBannerAction;
use App\Enums\PageBannerPage;
use App\Enums\UserRole;
use App\Models\PageBanner;
use App\Models\User;
use App\Repositories\Contracts\PageBannerRepositoryContract;
use App\Repositories\Contracts\StoredPictureRepositoryContract;
use App\Support\BannerImagePath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Admin\Banner\Livewire\PageBannerForm;
use Modules\Admin\Banner\Livewire\PageBannerList;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Admin → Page Banners and the five storefront heroes that show them.
 *
 *   php artisan test --testsuite=Smoke --filter=AdminPageBannersSmokeTest
 */
final class AdminPageBannersSmokeTest extends TestCase
{
    use RefreshDatabase;

    private ?User $adminUser = null;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
    }

    private function admin(): User
    {
        return $this->adminUser ??= User::query()->create([
            'name' => 'Banner Admin', 'email' => 'page-banner@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
    }

    private function banner(PageBannerPage $page, bool $active = true, bool $withMobile = false): PageBanner
    {
        return app(SavePageBannerAction::class)->handle(
            $page, $active, UploadedFile::fake()->image('b.jpg', 1920, 540),
            $withMobile ? UploadedFile::fake()->image('m.jpg', 1080, 1080) : null,
        );
    }

    /** @return iterable<string, array{PageBannerPage}> */
    public static function pages(): iterable
    {
        foreach (PageBannerPage::cases() as $page) {
            yield $page->value => [$page];
        }
    }

    public function test_only_admins_reach_the_screens(): void
    {
        $edit = route('admin.page-banner.edit', ['page' => 'stores']);
        $this->get(route('admin.page-banner.index'))->assertRedirect(route('admin.login'));
        $this->get($edit)->assertRedirect(route('admin.login'));

        $seller = User::query()->create([
            'name' => 'S', 'email' => 's@zooneone.test', 'password' => 'password', 'role' => UserRole::Seller, 'is_active' => true,
        ]);
        $this->actingAs($seller)->get(route('admin.page-banner.index'))->assertForbidden();
        $this->actingAs($seller)->get($edit)->assertForbidden();

        $list = $this->actingAs($this->admin())->get(route('admin.page-banner.index'))->assertOk();
        foreach (PageBannerPage::cases() as $page) {
            $list->assertSee(route('admin.page-banner.edit', ['page' => $page->value]), false)->assertSee(route($page->routeName()), false);
        }
        $this->actingAs($this->admin())->get($edit)->assertOk()->assertSee('Stores banner');
        $this->actingAs($this->admin())->get('/admin/page-banners/checkout/edit')->assertNotFound();
    }

    #[DataProvider('pages')]
    public function test_the_page_shows_its_banner_only_while_active(PageBannerPage $page): void
    {
        $url = route($page->routeName());
        $this->get($url)->assertOk()->assertDontSee('<picture class="page-banner', false)->assertSee('class="eyebrow"', false);

        $banner = $this->banner($page, withMobile: true);
        $this->get($url)->assertOk()
            ->assertSee('<picture class="page-banner own-mobile">', false)
            ->assertSee('<h1 class="sr-only">', false)
            ->assertDontSee('class="eyebrow"', false)
            ->assertSee('src="'.$banner->imageUrl().'" alt=""', false)
            // Phones get the small copy of the mobile picture.
            ->assertSee('srcset="'.BannerImagePath::smallUrl($banner->mobile_image_path).'"', false);

        Livewire::actingAs($this->admin())->test(PageBannerList::class)
            ->call('setActive', $page->value, false)->assertSee("The {$page->label()} banner is off.");
        $this->get($url)->assertOk()->assertDontSee('<picture class="page-banner', false);
    }

    public function test_a_banner_shows_on_its_own_page_only(): void
    {
        $this->banner(PageBannerPage::Stores);
        $this->get(route('customer.stores'))->assertSee('<picture class="page-banner">', false);
        $this->get(route('customer.services'))->assertDontSee('<picture class="page-banner">', false);
        $this->get(route('customer.home'))->assertDontSee('<picture class="page-banner">', false);
    }

    public function test_switching_on_needs_a_desktop_image(): void
    {
        Livewire::actingAs($this->admin())->test(PageBannerList::class)
            ->call('setActive', 'offers', true)->assertSee('Upload a desktop image for Offers first');
        $this->assertDatabaseCount('page_banners', 0);

        $form = Livewire::actingAs($this->admin())->test(PageBannerForm::class, ['page' => 'offers']);
        $form->set('form.is_active', true)->call('submit')
            ->assertHasErrors(['form.image' => 'required'])->assertDispatched('crud-focus-invalid', field: 'image');
        $form->set('form.is_active', false)->call('submit')->assertHasNoErrors()->assertRedirect(route('admin.page-banner.index'));

        // Removing the saved image while the banner is on is refused the same way.
        $this->banner(PageBannerPage::Offers);
        Livewire::actingAs($this->admin())->test(PageBannerForm::class, ['page' => 'offers'])
            ->set('removeImages.image', true)->call('submit')->assertHasErrors(['form.image' => 'required']);
    }

    public function test_the_form_refuses_files_that_are_not_usable_pictures(): void
    {
        $form = Livewire::actingAs($this->admin())->test(PageBannerForm::class, ['page' => 'services']);

        $form->set('form.image', UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'))->call('submit')->assertHasErrors('form.image');
        $form->set('form.image', UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'))->call('submit')->assertHasErrors('form.image');
        $form->set('form.image', UploadedFile::fake()->image('small.jpg', 400, 200))->call('submit')->assertSee('at least 1200 × 340 px');
        $form->set('form.mobile_image', UploadedFile::fake()->image('small.jpg', 300, 300))->call('submit')->assertSee('at least 640 × 640 px');
        $this->assertDatabaseCount('page_banners', 0);
    }

    public function test_replaced_and_removed_files_are_deleted(): void
    {
        $first = $this->banner(PageBannerPage::Categories, withMobile: true);
        $this->assertMatchesRegularExpression('#^banners/[a-f0-9]{32}\.jpg$#', $first->image_path);
        [$desktop, $mobile] = [$first->image_path, $first->mobile_image_path];

        Livewire::actingAs($this->admin())->test(PageBannerForm::class, ['page' => 'categories'])
            ->set('form.image', UploadedFile::fake()->image('new.png', 1920, 540))
            ->set('removeImages.mobile_image', true)
            ->call('submit')->assertHasNoErrors();

        $saved = PageBanner::query()->sole();
        Storage::disk('public')->assertMissing([$desktop, $mobile])->assertExists($saved->image_path);
        $this->assertNull($saved->mobile_image_path);
        $this->get(route('customer.categories'))->assertSee($saved->imageUrl(), false)->assertDontSee($desktop, false);
    }

    public function test_the_picture_jobs_treat_the_files_as_in_use(): void
    {
        $banner = $this->banner(PageBannerPage::Services, withMobile: true);
        $pictures = app(StoredPictureRepositoryContract::class);

        $this->assertTrue($pictures->isUsed($banner->image_path));
        $this->assertTrue($pictures->isUsed($banner->mobile_image_path));
    }

    public function test_a_missing_table_leaves_the_pages_working(): void
    {
        app(PageBannerRepositoryContract::class)->forget();
        Schema::drop('page_banners');

        $this->get(route('customer.stores'))->assertOk()->assertDontSee('<picture class="page-banner">', false);
    }
}
