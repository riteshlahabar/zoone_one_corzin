<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\ActiveMenuLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Admin\Navigation\AdminMenu;
use Modules\Seller\Shell\SellerMenu;
use Tests\Smoke\Concerns\BuildsASellerStore;
use Tests\Smoke\Concerns\ReadsTheSidebar;
use Tests\TestCase;

/**
 * Opening any sidebar link highlights exactly that link (and the group that
 * holds it), in both panels, including links that share a screen and differ
 * only by a filter.
 *
 *   php artisan test --filter=SidebarHighlightSmokeTest
 */
final class SidebarHighlightSmokeTest extends TestCase
{
    use BuildsASellerStore, ReadsTheSidebar, RefreshDatabase;

    public function test_every_admin_link_highlights_only_itself(): void
    {
        $this->actingAsAdmin();
        $this->assertEachLinkHighlightsItself(app(AdminMenu::class)->items());
    }

    public function test_every_seller_link_highlights_only_itself(): void
    {
        $this->buildApprovedStore('sidebar-product', BusinessType::Product);
        $this->actingAs($this->owner);
        $this->assertEachLinkHighlightsItself(app(SellerMenu::class)->for($this->store->fresh(), mayTrade: true));
    }

    public function test_every_link_of_a_services_store_highlights_only_itself(): void
    {
        $this->buildApprovedStore('sidebar-service', BusinessType::Service);
        $this->actingAs($this->owner);
        $this->assertEachLinkHighlightsItself(app(SellerMenu::class)->for($this->store->fresh(), mayTrade: true));
    }

    public function test_the_filter_decides_between_links_to_one_screen(): void
    {
        $this->actingAsAdmin();

        $cases = [
            // Other filters, a sort and a page number do not change the choice.
            [route('admin.vendor.index', ['f' => ['status' => 'pending', 'business_type' => 'food'], 'sort' => 'name', 'page' => 2]), 'Pending Approvals'],
            [route('admin.vendor.index', ['f' => ['status' => 'approved']]), 'All Vendors'],
            [route('admin.vendor.index', ['f' => ['status' => '']]), 'All Vendors'],
            [route('admin.order.index', ['f' => ['business_type' => 'food', 'status' => 'delivered']]), 'Food Orders'],
            [route('admin.order.index', ['page' => 2]), 'All Orders'],
            [route('admin.category.create'), 'Marketplace Categories'],
            [route('admin.subcategory.create'), 'Subcategories'],
            [route('admin.subcategory.index', ['f' => ['parent_id' => 1], 'page' => 2]), 'Subcategories'],
        ];

        foreach ($cases as [$url, $label]) {
            $this->assertSame([$label], $this->activeLeaves((string) $this->get($url)->assertOk()->getContent()), $url);
        }
    }

    public function test_a_screen_without_a_link_keeps_only_its_group_open(): void
    {
        $menu = [
            ['heading' => 'Any'],
            ['label' => 'Group', 'active' => 'admin.*', 'children' => [['label' => 'Child', 'route' => 'admin.order.index', 'active' => 'admin.order.index']]],
            ['label' => 'Also matching', 'route' => 'admin.order.index', 'active' => 'nothing.*'],
        ];
        $this->actingAsAdmin();
        $this->get(route('admin.vendor.index'))->assertOk();

        $marked = app(ActiveMenuLink::class)->mark($menu, request());
        $this->assertSame([false, true, false], array_column($marked, 'isActive'));
        $this->assertFalse($marked[1]['children'][0]['isActive']);
    }

    /** @param  list<array<string, mixed>>  $menu */
    private function assertEachLinkHighlightsItself(array $menu): void
    {
        $opened = 0;

        foreach ($menu as $item) {
            foreach (isset($item['heading']) ? [] : ($item['children'] ?? [$item]) as $link) {
                // A shortcut into the KYC screen: it redirects, so KYC documents is the page shown.
                $label = $link['route'] === 'seller.wallet.bank' ? 'KYC documents' : $link['label'];
                $group = $label === $link['label'] && isset($item['children']) ? [$item['label']] : [];

                $html = (string) $this->followingRedirects()->get(route($link['route'], $link['params'] ?? []))->assertOk()->getContent();

                $this->assertSame([$label], $this->activeLeaves($html), "Opening {$link['label']}");
                $this->assertSame($group, $this->activeGroups($html), "Opening {$link['label']}");
                $opened++;
            }
        }

        $this->assertGreaterThan(10, $opened);
    }

    /** @return list<string> */
    private function activeLeaves(string $html): array
    {
        return $this->activeLabels($html, fn (string $tag): bool => ! str_contains($tag, 'javascript:void(0)'));
    }

    /** @return list<string> */
    private function activeGroups(string $html): array
    {
        return $this->activeLabels($html, fn (string $tag): bool => str_contains($tag, 'javascript:void(0)'));
    }

    /** @return list<string> Labels without their badge count. */
    private function activeLabels(string $html, callable $keep): array
    {
        preg_match_all('/<a\b[^>]*\bdata-zo-active\b[^>]*>.*?<\/a>/s', $html, $found);

        return array_map(
            fn (string $tag): string => html_entity_decode(trim((string) preg_replace('/\s+\d+$/', '', $this->activeSidebarLabels($tag)[0]))),
            array_values(array_filter($found[0], $keep)),
        );
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::query()->create([
            'name' => 'Sidebar Admin', 'email' => 'sidebar-admin@zooneone.test', 'password' => 'password',
            'role' => UserRole::Admin, 'is_active' => true,
        ]));
    }
}
