<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Middleware;

use App\Actions\Seller\TouchSellerActivityAction;
use Closure;
use Illuminate\Http\Request;
use Modules\Seller\Shell\CurrentStore;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records that the owner is using the panel, which is what keeps a store out
 * of the nightly inactivity sweep.
 *
 * Sits on the whole `seller.role` group, not just the trading screens: a
 * pending or deactivated store uploading KYC is using its account too.
 *
 * Runs after EnsureSellerRole, which has already proved the account is an
 * active seller. Every panel screen is a real request — Livewire's own
 * /livewire/update endpoint is outside this group, so an order handled on the
 * detail screen is still covered by the GET that opened it.
 */
final class TouchSellerActivity
{
    public function __construct(private readonly TouchSellerActivityAction $touch) {}

    public function handle(Request $request, Closure $next): Response
    {
        $seller = app(CurrentStore::class)->get();

        if ($seller !== null) {
            $this->touch->handle($seller);
        }

        return $next($request);
    }
}
