<?php

declare(strict_types=1);

namespace App\Support;

/** The browser title of a page that names none, and of the home page until SEO Settings are saved. */
final class HomePageTitle
{
    public static function default(): string
    {
        return BusinessName::current().' — Discover Offers. Shop Smart.';
    }
}
