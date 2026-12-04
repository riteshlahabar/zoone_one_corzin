<?php

declare(strict_types=1);

namespace Modules\Admin\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authorisation for every /admin screen. An unauthenticated visitor is sent to
 * /admin/login; a signed-in non-admin is refused rather than redirected, so a
 * seller or customer account can never probe the panel.
 */
final class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect()->guest(route('admin.login'));
        }

        if (! $user->isAdmin() || ! $user->canSignIn()) {
            abort(403, 'This area is for administrators.');
        }

        return $next($request);
    }
}
