<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;
use Symfony\Component\HttpFoundation\Response;

/**
 * The account door. Browsing the storefront needs no account; a cart, a
 * checkout, an order or an address does — and it must be a customer account
 * that is still active.
 *
 * A guest is sent to the storefront's own sign-in screen with the page it
 * wanted remembered, because `auth` would redirect to the framework's default
 * route('login'), which this app does not define. An account of the wrong
 * role is signed out rather than shown a customer area it may not use, which
 * is exactly how EnsureSellerRole treats a non-seller.
 */
final class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null) {
            app(ReturnAfterSignIn::class)->remember($request->fullUrl());

            return redirect()->route('customer.login');
        }

        if ($user->role !== UserRole::Customer || ! $user->canSignIn()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('customer.login')
                ->withErrors(['email' => 'That account cannot use the customer area.']);
        }

        return $next($request);
    }
}
