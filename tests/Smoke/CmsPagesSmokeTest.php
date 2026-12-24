<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\CmsPage;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Admin\Cms\Livewire\CmsPageForm;
use Modules\Admin\Cms\Livewire\CmsPageList;
use Tests\TestCase;

/**
 * Content pages: admin CRUD, /page/{slug} on the storefront, and the
 * whitelist sanitiser that stands between an admin-written body and the page.
 *
 *   php artisan test --testsuite=Smoke --filter=CmsPagesSmokeTest
 */
final class CmsPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->firstOrCreate(['email' => 'cms-admin@zooneone.test'], [
            'name' => 'Smoke Admin', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]);
    }

    public function test_the_five_pages_are_seeded_and_published(): void
    {
        $this->assertSame(
            ['about-us', 'privacy-policy', 'refund-policy', 'seller-terms', 'terms-and-conditions'],
            CmsPage::query()->published()->orderBy('slug')->pluck('slug')->all(),
        );
    }

    public function test_the_admin_screens_are_gated(): void
    {
        $this->get(route('admin.cms.index'))->assertRedirect(route('admin.login'));

        $customer = User::query()->create([
            'name' => 'C', 'email' => 'cms-c@zooneone.test', 'password' => 'password',
            'role' => UserRole::Customer, 'is_active' => true,
        ]);
        $this->actingAs($customer)->get(route('admin.cms.index'))->assertForbidden();
    }

    public function test_admin_lists_creates_and_edits_a_page(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.cms.index'))->assertOk()->assertSee('Privacy Policy');

        Livewire::actingAs($admin)->test(CmsPageForm::class)
            ->set('form.title', 'Shipping Policy')
            ->set('form.slug', 'shipping-policy')
            ->set('form.body', 'Orders ship in two days.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.cms.index'));

        $page = CmsPage::query()->where('slug', 'shipping-policy')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.cms.edit', ['id' => $page->id]))->assertOk()->assertSee('Shipping Policy');
    }

    public function test_the_form_validates_each_field(): void
    {
        Livewire::actingAs($this->admin())->test(CmsPageForm::class)
            ->set('form.title', '')
            ->set('form.slug', 'Privacy Policy!')
            ->set('form.body', '')
            ->call('submit')
            ->assertHasErrors(['form.title' => 'required', 'form.slug' => 'regex', 'form.body' => 'required'])
            ->assertDispatched('crud-focus-invalid', field: 'title');

        Livewire::actingAs($this->admin())->test(CmsPageForm::class)
            ->set('form.title', 'Dup')
            ->set('form.slug', 'privacy-policy')
            ->set('form.body', 'x')
            ->call('submit')
            ->assertHasErrors(['form.slug' => 'unique']);
    }

    /** A file has no web address: a known title keeps its own, a new title makes one. */
    public function test_the_import_finds_a_page_by_its_title(): void
    {
        CmsPage::query()->where('slug', 'about-us')->update(['title' => 'Our Story']);
        $import = fn (string $rows) => Livewire::actingAs($this->admin())->test(CmsPageList::class)->call('openImport')
            ->set('importFile', UploadedFile::fake()->createWithContent('pages.csv', "Title,Body,Published\n{$rows}"))->call('import');

        $this->assertFalse($import("Our Story,New text,yes\nShipping Policy,Ships fast,no\n")->get('showImport'));
        $this->assertSame('New text', CmsPage::query()->where('slug', 'about-us')->sole()->body);
        $this->assertSame('Shipping Policy', CmsPage::query()->where('slug', 'shipping-policy')->sole()->title);

        // "About Us" would need the web address "Our Story" has.
        $import("About Us,Hijack,yes\n")->assertSee('A web address cannot be made from the title');
        $this->assertSame('New text', CmsPage::query()->where('slug', 'about-us')->sole()->body);
    }

    public function test_admin_deletes_a_page(): void
    {
        $page = CmsPage::query()->where('slug', 'about-us')->firstOrFail();

        Livewire::actingAs($this->admin())->test(CmsPageList::class)
            ->call('rowAction', 'delete', $page->id);

        $this->assertNull(CmsPage::query()->find($page->id));
    }

    public function test_a_published_page_renders_in_the_storefront_and_the_footer_links_it(): void
    {
        $this->get(route('customer.page', ['slug' => 'privacy-policy']))
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Help &amp; Policies', false)
            ->assertSee(route('customer.page', ['slug' => 'refund-policy']), false);
    }

    public function test_an_unpublished_or_unknown_page_is_a_404(): void
    {
        CmsPage::query()->where('slug', 'refund-policy')->update(['is_published' => false]);

        $this->get(route('customer.page', ['slug' => 'refund-policy']))->assertNotFound();
        $this->get('/page/no-such-page')->assertNotFound();
    }

    public function test_the_body_is_sanitised_on_output(): void
    {
        CmsPage::query()->where('slug', 'about-us')->update(['body' => '<p onclick="steal()">Hello <b>world</b></p>'
            .'<script>alert(1)</script><img src=x onerror=alert(2)><a href="javascript:alert(3)">bad</a>'
            .'<a href="https://example.com" style="x">good</a><iframe src="//evil"></iframe>']);

        $page = (string) $this->get(route('customer.page', ['slug' => 'about-us']))->assertOk()->getContent();
        // Only the article body: the shell itself has onclick handlers.
        $html = Str::between($page, '<div class="cms-body">', '</article>');

        $this->assertStringContainsString('<p>Hello <b>world</b></p>', $html);
        $this->assertStringContainsString('<a href="https://example.com" rel="nofollow noopener noreferrer">good</a>', $html);
        foreach (['alert(1)', 'onerror', 'onclick', 'javascript:alert', 'evil', 'steal()'] as $bad) {
            $this->assertStringNotContainsString($bad, $html);
        }
    }

    public function test_the_sanitiser_rejects_obfuscated_schemes_and_keeps_text(): void
    {
        $this->assertSame('<a>x</a>', HtmlSanitizer::clean('<a href="jav&#x61;script:alert(1)">x</a>'));
        $this->assertSame('<a>x</a>', HtmlSanitizer::clean("<a href=\" java\tscript:alert(1)\">x</a>"));
        $this->assertSame('<a>x</a>', HtmlSanitizer::clean('<a href="//evil.example/x">x</a>'));
        $this->assertSame('kept', HtmlSanitizer::clean('<div><span>kept</span></div>'));
        $this->assertSame('', HtmlSanitizer::clean('<svg><script>alert(1)</script></svg><!-- c -->'));
        $this->assertSame('&lt;b&gt;', strip_tags(HtmlSanitizer::clean('&lt;b&gt;')));
    }

    public function test_a_plain_text_body_becomes_escaped_paragraphs(): void
    {
        CmsPage::query()->where('slug', 'about-us')->update(['body' => "Fish & \"chips\"\n\nSecond para"]);

        $page = CmsPage::query()->where('slug', 'about-us')->firstOrFail();

        $this->assertStringContainsString('<p>Second para</p>', $page->safeBody());
        $this->assertStringContainsString('&amp;', $page->safeBody());
    }
}
