<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Middleware;

use App\Support\SellerMembership;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The panel door. A signed-in account reaches /seller only when it is a seller
 * account, or a staff user of one, that is still active; anyone else is signed
 * out rather than shown a panel they may not use. Checked on every page and
 * every Livewire call, so a staff user the owner switched off or deleted is out
 * at the next request on every device.
 */
final class EnsureSellerRole
{
    public function __construct(private readonly SellerMembership $membership) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect()->route('seller.login');
        }

        if (! $this->membership->mayEnter($user)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('seller.login')
                ->withErrors(['login' => 'That account cannot use the seller panel.']);
        }

        return $next($request);
    }
}
