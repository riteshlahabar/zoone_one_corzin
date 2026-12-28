<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Support\BrandImages;
use Illuminate\Http\RedirectResponse;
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
        return $this->stream($settings->current()->logo_path, asset(BrandImages::BUNDLED_LOGO), 'logo');
    }

    /** The website footer's own logo, else the logo above. */
    public function footerLogo(BusinessSettingRepositoryContract $settings): Response
    {
        return $this->stream($settings->current()->footer_logo_path ?? null, BrandImages::logoUrl(), 'footer-logo');
    }

    /** Requirement 11.4: the favicon set in Business settings, else the bundled one. */
    public function favicon(BusinessSettingRepositoryContract $settings): Response
    {
        return $this->stream($settings->current()->favicon_path ?? null, asset(BrandImages::BUNDLED_FAVICON), 'favicon');
    }

    /** `/favicon.ico`, asked for by browsers on pages that name no icon. */
    public function rootFavicon(): RedirectResponse
    {
        return redirect()->to(BrandImages::faviconUrl());
    }

    private function stream(?string $path, string $fallback, string $name): Response
    {
        $disk = Storage::disk('local');

        if ($path === null || ! $disk->exists($path)) {
            return redirect()->to($fallback);
        }

        // The versioned URL changes with each upload, so it may be kept for
        // good. Any other URL is asked for again every time. Private: the
        // response passes through the session.
        $current = request()->query('v') === BrandImages::version($path);

        return $disk->response($path, $name, [
            'Cache-Control' => $current ? 'private, max-age=31536000, immutable' : 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ], 'inline');
    }
}
