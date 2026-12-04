<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The panel door. A signed-in account reaches /seller only when it is a seller
 * account that is still active; anyone else is signed out rather than shown a
 * panel they may not use.
 */
final class EnsureSellerRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect()->route('seller.login');
        }

        if ($user->role !== UserRole::Seller || ! $user->canSignIn()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('seller.login')
                ->withErrors(['email' => 'That account cannot use the seller panel.']);
        }

        return $next($request);
    }
}
