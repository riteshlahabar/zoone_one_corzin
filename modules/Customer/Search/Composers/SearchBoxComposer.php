<?php

declare(strict_types=1);

namespace Modules\Customer\Search\Composers;

use Illuminate\View\View;
use Modules\Customer\Search\Support\SearchCriteria;

/**
 * Keeps the header box filled in on the results page. Other screens use
 * `?q=` for their own filter, so there the box stays empty.
 */
final class SearchBoxComposer
{
    public function compose(View $view): void
    {
        $view->with('searchBox', request()->routeIs('customer.search')
            ? SearchCriteria::fromRequest(request())
            : SearchCriteria::none());
    }
}
