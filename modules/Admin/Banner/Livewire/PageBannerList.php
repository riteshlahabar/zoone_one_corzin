<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Actions\Banner\SetPageBannerActiveAction;
use App\Enums\PageBannerPage;
use App\Repositories\Contracts\PageBannerRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * Admin → Page Banners: the top banner image of each storefront landing page.
 *
 * The pages are PageBannerPage, not rows, so this is not a DataTable: there is
 * nothing to add, delete, search, sort or page through, and nothing to import
 * or export (a file cannot carry the images).
 */
#[Layout('cuba.layouts.master')]
final class PageBannerList extends Component
{
    /** @var array{variant: string, text: string}|null the last action's message */
    #[Locked]
    public ?array $notice = null;

    public function setActive(string $page, bool $active): void
    {
        $chosen = PageBannerPage::tryFrom($page) ?? abort(404);

        try {
            app(SetPageBannerActiveAction::class)->handle($chosen, $active);
            $this->notice = ['variant' => 'success', 'text' => $active
                ? "The {$chosen->label()} page now shows its banner image."
                : "The {$chosen->label()} banner is off. The page shows its own colours."];
        } catch (RuntimeException $e) {
            $this->notice = ['variant' => 'danger', 'text' => $e->getMessage()];
        }
    }

    public function render(): View
    {
        return view('admin::banner.page-banners', [
            'pages' => PageBannerPage::cases(),
            'banners' => app(PageBannerRepositoryContract::class)->byPage(),
        ]);
    }
}
