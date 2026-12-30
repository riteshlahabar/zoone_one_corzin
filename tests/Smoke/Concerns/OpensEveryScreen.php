<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\PageBannerPage;
use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Livewire;

/**
 * Every GET screen of a surface, found by its route, with parameters for the
 * rows BuildsEveryStatus made. Collects the machine text each one shows.
 */
trait OpensEveryScreen
{
    use BuildsEveryStatus, ReadsVisibleText;

    /** Files, pictures and redirects: no page of words to read. */
    private const NOT_SCREENS = '/(photo|document|logo|favicon|invoice|customer\.pay|place\.public)$|^customer\.$/';

    /** Route name (or its start) => the table whose rows fill {id}. */
    private const TABLES = [
        'admin.attribute' => 'attributes', 'admin.banner' => 'home_banners', 'admin.booking' => 'bookings', 'admin.category' => 'roots',
        'admin.commission' => 'commission_slabs', 'admin.customer' => 'customers', 'admin.gst' => 'gst_rates', 'admin.order' => 'orders',
        'admin.cms' => 'cms_pages', 'admin.refund' => 'refund_requests', 'admin.review' => 'reviews', 'admin.seller' => 'sellers',
        'admin.selling-unit' => 'selling_units', 'admin.place' => 'places',
        'admin.product-approval' => 'products', 'admin.payout' => 'payouts', 'admin.subcategory' => 'children', 'admin.subscription.plan' => 'subscription_plans',
        'admin.subscription.coupon' => 'subscription_coupons', 'admin.subscription' => 'seller_subscriptions', 'admin.support' => 'support_tickets', 'admin.vendor' => 'seller_accounts',
        'admin.table-booking' => 'table_bookings', 'customer.table.book' => 'sellers', 'customer.table.show' => 'table_bookings',
        'seller.lodging.types' => 'lodging_room_types', 'seller.lodging' => 'lodging_bookings',
        'customer.lodging.book' => 'sellers', 'customer.lodging.show' => 'lodging_bookings',
        'seller.table-booking.tables' => 'dining_tables', 'seller.table-booking' => 'table_bookings',
        'customer.booking' => 'bookings', 'customer.order' => 'orders', 'customer.offer' => 'coupons', 'customer.place.listed' => 'places', 'customer.place' => 'sellers',
        'customer.trader.listed' => 'places', 'customer.trader' => 'sellers', 'seller.trader' => 'trader_products',
        'customer.store' => 'sellers', 'customer.item' => 'items', 'customer.book' => 'service', 'customer.services' => 'service',
        'seller.booking' => 'bookings', 'seller.coupon' => 'coupons', 'seller.enquiry' => 'enquiries', 'seller.item' => 'products',
        'seller.order' => 'orders', 'seller.service' => 'service', 'seller.staff' => 'seller_staff', 'seller.stores' => 'sellers',
    ];

    /** @var array<string, list<string>> screen => machine text found on it */
    private array $found = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->buildEveryStatus();
    }

    /** @return list<string> The screens that opened for this person. */
    private function openAll(string $prefix, ?User $user): array
    {
        $opened = [];

        foreach ($this->screens($prefix) as $route) {
            foreach ($this->paramsFor($route) as $params) {
                $page = ($user === null ? $this : $this->actingAs($user))->get(route($route->getName(), $params));
                $this->assertLessThan(500, $page->status(), $route->getName());

                if ($page->status() === 200) {
                    $opened[] = $route->getName();
                    $this->readPage((string) $route->getName(), (string) $page->getContent());
                }
            }
        }

        return array_values(array_unique($opened));
    }

    /** @return list<RoutingRoute> */
    private function screens(string $prefix): array
    {
        return array_values(array_filter(
            iterator_to_array(Route::getRoutes(), false),
            fn (RoutingRoute $route): bool => in_array('GET', $route->methods(), true)
                && str_starts_with((string) $route->getName(), $prefix)
                && preg_match(self::NOT_SCREENS, (string) $route->getName()) !== 1,
        ));
    }

    /** The Livewire class a screen is, or null for a plain controller. */
    private function componentOf(RoutingRoute $route): ?string
    {
        $alias = $route->getAction('livewire_component');

        if (is_string($alias)) {
            return Livewire::new($alias)::class;
        }

        $uses = $route->getAction('uses');
        $class = is_string($uses) ? (string) strtok($uses, '@') : '';

        return is_subclass_of($class, Component::class) ? $class : null;
    }

    /**
     * The first row of the screen this person may open, so a form is never
     * tested on another store's refusal.
     *
     * @return array<string, mixed>|null
     */
    private function openableParams(RoutingRoute $route, ?User $user): ?array
    {
        foreach ($this->paramsFor($route) as $params) {
            $page = ($user === null ? $this : $this->actingAs($user))->get(route($route->getName(), $params));

            if ($page->status() === 200) {
                return $params;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> One set of route parameters per row worth opening. */
    private function paramsFor(RoutingRoute $route): array
    {
        $names = $route->parameterNames();

        return match (true) {
            $names === [] => [[]],
            $names === ['slug'] => [['slug' => DB::table('cms_pages')->value('slug')]],
            $names === ['page'] => array_map(fn (string $page): array => ['page' => $page], PageBannerPage::keys()),
            $names === ['category'] => [['category' => str_contains((string) $route->getName(), 'services') ? 'cleaning' : 'biryani']],
            $names === ['id', 'itemId'] => DB::table('items')->where('seller_id', $this->store->id)->pluck('id')
                ->map(fn ($id): array => ['id' => $this->store->id, 'itemId' => $id])->all(),
            default => $this->rowsFor((string) $route->getName())->map(fn ($id): array => ['id' => (int) $id])->all(),
        };
    }

    /** @return Collection<int, mixed> */
    private function rowsFor(string $name): Collection
    {
        $start = collect(array_keys(self::TABLES))->first(fn (string $start): bool => str_starts_with($name, $start));
        $this->assertNotNull($start, "Say in TABLES which rows {$name} opens.");

        return match ($table = self::TABLES[$start]) {
            'roots' => DB::table('categories')->whereNull('parent_id')->pluck('id'),
            'children' => DB::table('categories')->whereNotNull('parent_id')->pluck('id'),
            'customers' => collect([$this->customer->id]),
            'service' => collect([$this->service->id]),
            'products' => DB::table('items')->where('seller_id', $this->store->id)->pluck('id'),
            default => DB::table($table)->pluck('id'),
        };
    }

    private function readPage(string $screen, string $html): void
    {
        $this->read($screen, $this->visibleText($html));
        $this->found = array_merge_recursive($this->found, array_filter([$screen => $this->rawCodes($html)]));
    }

    private function read(string $screen, string $text): void
    {
        foreach ($this->machineText($text) as $words) {
            $this->found[$screen][] = $words;
        }
    }

    private function assertOnlyWords(): void
    {
        $lines = [];

        foreach ($this->found as $screen => $words) {
            $lines[] = $screen.': '.implode(' | ', array_slice(array_unique($words), 0, 12));
        }

        $this->assertSame('', implode("\n", $lines), "Machine text is shown to people:\n".implode("\n", $lines));
    }
}
