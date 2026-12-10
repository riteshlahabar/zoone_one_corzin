<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\Composers;

use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\CmsPageRepositoryContract;
use Illuminate\View\View;

/**
 * Hands the storefront header and footer what Admin → Business settings and
 * Content pages control: `$business` (name, logo, contact, social links,
 * signup switch) and `$footerPages` (slug => title). Both are cached reads.
 */
final class StorefrontChromeComposer
{
    public function __construct(
        private readonly BusinessSettingRepositoryContract $settings,
        private readonly CmsPageRepositoryContract $pages,
    ) {}

    public function compose(View $view): void
    {
        $view->with([
            'business' => $this->settings->current(),
            'footerPages' => $this->pages->publishedLinks(),
        ]);
    }
}
