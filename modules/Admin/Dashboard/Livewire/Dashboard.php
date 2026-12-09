<?php

declare(strict_types=1);

namespace Modules\Admin\Dashboard\Livewire;

use App\Enums\SellerStatus;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Counts for what exists today. Order and GMV widgets arrive with those modules. */
#[Layout('cuba.layouts.master')]
class Dashboard extends Component
{
    public function render(): View
    {
        $sellers = app(SellerRepositoryContract::class);
        $catalog = app(CatalogRepositoryContract::class);

        return view('admin::dashboard.index', [
            'verticalCount' => $catalog->superCategoryQuery()->count(),
            'categoryCount' => $catalog->categoryQuery()->count(),
            'sellerCounts' => $sellers->countsByStatus(),
            'pendingCount' => $sellers->countWithStatus(SellerStatus::Pending),
            'newSellers' => $sellers->latestRegistered(5),
        ]);
    }
}
