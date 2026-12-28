<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\Contracts\BusinessSettingRepositoryContract;

/**
 * The one source of the marketplace's logo and favicon URLs, on every
 * surface: the upload from Business settings, else the images that ship with
 * the application.
 *
 * Each upload is stored under a new random name, so the version taken from
 * that name changes with it and no browser keeps showing the old picture.
 */
final class BrandImages
{
    public const BUNDLED_LOGO = 'assets/customer/zoone-one-logo.webp';

    /** The wordmark without its tagline, for the panels' 35px slot. */
    public const BUNDLED_PANEL_LOGO = 'assets/brand/zoone-one-lockup.webp';

    public const BUNDLED_ICON = 'assets/brand/zoone-one-icon-180.png';

    public const BUNDLED_FAVICON = 'assets/brand/favicon.ico';

    public static function hasLogo(): bool
    {
        return filled(self::path('logo_path'));
    }

    public static function hasFavicon(): bool
    {
        return filled(self::path('favicon_path'));
    }

    public static function hasFooterLogo(): bool
    {
        return filled(self::path('footer_logo_path'));
    }

    public static function logoUrl(string $bundled = self::BUNDLED_LOGO): string
    {
        return self::hasLogo()
            ? route('customer.brand.logo', ['v' => self::version(self::path('logo_path'))])
            : asset($bundled);
    }

    /** The website footer only: its own logo, else the logo as everywhere. */
    public static function footerLogoUrl(): string
    {
        return self::hasFooterLogo()
            ? route('customer.brand.footer-logo', ['v' => self::version(self::path('footer_logo_path'))])
            : self::logoUrl();
    }

    public static function faviconUrl(string $bundled = self::BUNDLED_FAVICON): string
    {
        return self::hasFavicon()
            ? route('customer.brand.favicon', ['v' => self::version(self::path('favicon_path'))])
            : asset($bundled);
    }

    /** The collapsed sidebar's square mark: the favicon, else the logo made to fit, else the bundled icon. */
    public static function panelIconUrl(): string
    {
        return self::hasFavicon() ? self::faviconUrl() : self::logoUrl(self::BUNDLED_ICON);
    }

    public static function version(?string $path): string
    {
        return substr(hash('sha256', (string) $path), 0, 12);
    }

    /** A row cached before the column existed has no such attribute. */
    private static function path(string $column): ?string
    {
        return app(BusinessSettingRepositoryContract::class)->current()->{$column} ?? null;
    }
}
