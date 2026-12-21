<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Seller\Access\PanelGate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a staff user open only the areas the owner ticked. The route's name
 * decides (Modules\Seller\Access\RouteAreas), so a direct link, a download and
 * an export are refused like the page they belong to. The owner always passes.
 *
 * Registered as persistent Livewire middleware: a button press is checked
 * against the route of the page it was drawn on. A component nested on another
 * area's page (the shutter on the dashboard) checks its own permission too.
 */
final class EnsureSellerArea
{
    private const REFUSAL = 'You do not have permission for this. Ask the account owner.';

    public function __construct(private readonly PanelGate $gate) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->gate->mayOpen($request->route()?->getName())) {
            return $next($request);
        }

        // Livewire shows an error of its own; only a page or a link gets a page.
        abort_if($request->hasHeader('X-Livewire') || $request->expectsJson(), 403, self::REFUSAL);

        return response()->view('seller-access::refused', [
            'pageTitle' => 'No permission',
            'heading' => 'You cannot open this page',
            'message' => self::REFUSAL,
        ], 403);
    }
}
