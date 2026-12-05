<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire;

use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * `/categories` — the public taxonomy directory.
 *
 * A pure browse screen: one section per active vertical, one card per active
 * root category, each card linking to the one listing screen at `/c/{slug}`.
 * There is no cart action, no form and no identifier in the URL, so there is
 * nothing to authorize here beyond what the query itself refuses: the
 * repository returns active rows only, so an inactive vertical or category
 * cannot reach a guest's browser.
 *
 * The directory is built from data, not from a hard-coded vertical list — an
 * admin adding a vertical adds a section without a deploy. Verticals the
 * domain does not model (bookable services, nearby places) are deliberately
 * absent rather than stubbed; see docs/map/customer-categories.md.
 */
#[Layout('customer::layouts.app')]
#[Title('All Categories | ZOONE ONE')]
final class CategoryDirectory extends Component
{
    public function render(): View
    {
        return view('customer::catalog.categories', [
            'verticals' => app(CatalogRepositoryContract::class)->publicDirectory(),
        ]);
    }
}
