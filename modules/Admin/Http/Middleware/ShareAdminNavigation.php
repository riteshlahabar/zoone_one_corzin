<?php

declare(strict_types=1);

namespace Modules\Admin\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Modules\Admin\Navigation\AdminMenu;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives the shared Cuba layout its panel context. Each panel shares its own, so
 * the layout never asks which panel it is rendering and the two never couple.
 */
final class ShareAdminNavigation
{
    public function __construct(private readonly AdminMenu $menu) {}

    public function handle(Request $request, Closure $next): Response
    {
        View::share([
            'panelMenu' => $this->menu->items(),
            'panelHome' => 'admin.dashboard',
            'panelLabel' => 'Admin panel',
            'panelTitle' => 'Admin',
            'logoutRoute' => 'admin.logout',
        ]);

        return $next($request);
    }
}
