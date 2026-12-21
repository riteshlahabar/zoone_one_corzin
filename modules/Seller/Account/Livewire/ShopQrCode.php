<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Repositories\Contracts\SellerRepositoryContract;
use App\ShopQr\QrPng;
use App\ShopQr\ShopLink;
use App\Support\StoreLaunchStatus;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;

/**
 * Account → Shop QR Code: the code a seller prints and sticks in the shop, so
 * a customer's phone camera opens the store's public page. Read-only, for the
 * store the panel is on (CurrentStore); no id is taken from the browser.
 *
 * A store customers cannot see yet still gets its code, with a note: the
 * address is permanent, so it may be printed before the store goes live.
 */
#[Layout('cuba.layouts.master')]
final class ShopQrCode extends Component
{
    public function render(): View
    {
        $current = app(CurrentStore::class);
        $store = $current->orFail();
        $link = app(ShopLink::class);
        $live = app(SellerRepositoryContract::class)->findPubliclyListed((int) $store->id) !== null;

        return view('seller-account::shop-qr', [
            'storeName' => $store->store_name,
            'url' => $link->url($store),
            'qr' => 'data:image/png;base64,'.base64_encode(app(QrPng::class)->render($link->url($store))),
            'notLive' => $live ? null : app(StoreLaunchStatus::class)->message($store),
            'hasOtherStores' => $current->account()?->stores()->count() > 1,
        ])->layoutData([
            'pageTitle' => 'Shop QR Code',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'Shop QR Code']],
        ]);
    }
}
