<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * `/brand/logo` — the uploaded business logo, or the bundled ZOONE ONE logo
 * when none is set. Public by design (it is in every page header). The path
 * comes only from the settings row, never from the request, so nothing else
 * on the private disk is reachable here.
 */
final class BrandLogoController
{
    public function __invoke(BusinessSettingRepositoryContract $settings): Response
    {
        $path = $settings->current()->logo_path;
        $disk = Storage::disk('local');

        if ($path === null || ! $disk->exists($path)) {
            return redirect()->to(asset('assets/customer/zoone-one-logo.webp'));
        }

        return $disk->response($path, 'logo', [
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ], 'inline');
    }
}
