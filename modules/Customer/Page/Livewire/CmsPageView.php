<?php

declare(strict_types=1);

namespace Modules\Customer\Page\Livewire;

use App\Repositories\Contracts\CmsPageRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * `/page/{slug}` — an admin-written content page. Only a published page
 * resolves; anything else is a 404. The body reaches the view through
 * CmsPage::safeBody(), the whitelist sanitiser, never raw.
 */
#[Layout('customer::layouts.app')]
final class CmsPageView extends Component
{
    #[Locked]
    public string $slug = '';

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    public function render(): View
    {
        $page = app(CmsPageRepositoryContract::class)->findPublishedBySlug($this->slug) ?? abort(404);

        return view('customer::page.show', ['page' => $page])
            ->title($page->title.' — ZOONE ONE');
    }
}
