<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Middleware;

use App\Enums\UserRole;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin → Business settings → maintenance switch. Wraps only the storefront
 * route group, so /admin and /seller never pass through here. A signed-in
 * admin still sees the storefront, to check it before switching back. The
 * brand logo and favicon stay reachable for the maintenance page itself.
 */
final class ShowMaintenancePage
{
    public function __construct(private readonly BusinessSettingRepositoryContract $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $setting = $this->settings->current();

        if (! $setting->maintenance_enabled
            || $request->routeIs('customer.brand.*')
            || $request->user()?->role === UserRole::Admin) {
            return $next($request);
        }

        return response()->view('customer::shell.maintenance', ['business' => $setting], 503, ['Retry-After' => '3600']);
    }
}
