<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Support\SellerItemKinds;
use Modules\Seller\Access\PanelGate;

/**
 * Which parts the dashboard shows for the open store's business type: its
 * quick buttons (the first is the main one), orders or bookings, and whether
 * there is any stock to run low.
 */
final readonly class DashboardLayout
{
    /** @var list<array{label: string, route: string, icon: string}> */
    public array $buttons;

    /** @param  list<array{label: string, route: string, icon: string}>  $buttons  only those the signed-in user may open */
    private function __construct(
        array $buttons,
        public string $listRoute,
        public bool $takesBookings,
        public bool $watchesStock,
    ) {
        $gate = app(PanelGate::class);
        $this->buttons = $gate->isStaff()
            ? array_values(array_filter($buttons, fn (array $button): bool => $gate->mayOpen($button['route'])))
            : $buttons;
    }

    public static function for(?Seller $seller): self
    {
        $words = StoreWords::for($seller);
        $timings = self::button('Store timings', 'seller.store.timings', 'fa-clock');

        if (SellerItemKinds::type($seller) === BusinessType::Service) {
            return new self([
                self::button('Add service', 'seller.service.create', 'fa-plus'),
                self::button('New bookings', 'seller.booking.index', 'fa-inbox'),
                self::button('Time slots', 'seller.booking.slots', 'fa-calendar-days'),
                $timings,
            ], listRoute: 'seller.service.index', takesBookings: true, watchesStock: false);
        }

        return new self([
            self::button($words->addItem, 'seller.item.create', 'fa-plus'),
            self::button('Incoming orders', 'seller.order.incoming', 'fa-inbox'),
            self::button($words->board, 'seller.item.stock', $words->countsStock ? 'fa-boxes-stacked' : 'fa-utensils'),
            $timings,
        ], listRoute: 'seller.item.index', takesBookings: false, watchesStock: $words->countsStock);
    }

    /** @return array{label: string, route: string, icon: string} */
    private static function button(string $label, string $route, string $icon): array
    {
        return ['label' => $label, 'route' => $route, 'icon' => $icon];
    }
}
