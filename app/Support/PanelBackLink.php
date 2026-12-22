<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;

/**
 * Where the Back button of an Admin or Seller screen leads when the browser has
 * no earlier page of the same panel: the list of the screen's own section, else
 * the panel's home. Worked out from the route name alone, never from the
 * request's input. public/assets/js/zooneone-back.js prefers the real previous page.
 */
final class PanelBackLink
{
    /** Screens whose list is not their section's `index` (or `overview`). */
    private const PARENTS = [
        'admin.seller.listing' => 'admin.seller.listings',
        'admin.wallet.adjust' => 'admin.wallet.ledger',
        'seller.order.show' => 'seller.order.incoming',
        'seller.wallet.withdraw' => 'seller.wallet.withdrawals',
    ];

    public function __construct(
        private readonly Router $router,
        private readonly UrlGenerator $urls,
    ) {}

    /**
     * @param  array<string, mixed>  $parameters  The current route's own.
     * @param  string  $home  Route name of the panel's home, one this account may open.
     * @param  (Closure(string): bool)|null  $mayOpen  A list this account may not open gives way to the home.
     * @return ?string Null on the home itself, which has no Back button.
     */
    public function url(?string $route, array $parameters, string $home, ?Closure $mayOpen = null): ?string
    {
        if ($route === $home) {
            return null;
        }

        $parent = $this->parent((string) $route);
        $parent = $parent !== null && ($mayOpen === null || $mayOpen($parent)) ? $parent : $home;
        $wanted = $this->router->getRoutes()->getByName($parent)?->parameterNames() ?? [];

        return $this->urls->route($parent, array_intersect_key($parameters, array_flip($wanted)));
    }

    private function parent(string $route): ?string
    {
        if (isset(self::PARENTS[$route])) {
            return self::PARENTS[$route];
        }

        $section = substr($route, 0, (int) strrpos($route, '.'));

        foreach (['index', 'overview'] as $list) {
            if ($this->router->has("{$section}.{$list}")) {
                return "{$section}.{$list}" === $route ? null : "{$section}.{$list}";
            }
        }

        return null;
    }
}
