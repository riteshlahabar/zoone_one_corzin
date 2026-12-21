<?php

declare(strict_types=1);

namespace App\Pictures;

/**
 * What an uploaded picture is for, which decides how large it is kept: about
 * three times the widest place it is shown, so it stays sharp on phones.
 */
enum PicturePurpose
{
    case BannerDesktop;
    case BannerMobile;
    case BusinessLogo;
    case Favicon;
    case StoreLogo;
    case StoreCover;
    case Category;
    case Coupon;
    case ItemPhoto;
    case ReturnPhoto;
    case Document;

    /** Longest side of the stored picture, in pixels. Smaller pictures are never enlarged. */
    public function maxSide(): int
    {
        return match ($this) {
            self::BannerDesktop, self::StoreCover => 1920,
            self::BannerMobile => 1280,
            self::BusinessLogo, self::StoreLogo => 800,
            // One file for the browser tab, the phone home screen and the collapsed sidebar.
            self::Favicon => 192,
            self::Category => 1000,
            self::Coupon, self::ItemPhoto, self::ReturnPhoto => 1600,
            // About 200 dots per inch on an A4 page: small print stays readable.
            self::Document => 2400,
        };
    }

    /** @return array{0: int, 1: int} JPG/WebP quality tried first, and the lowest before the picture is made smaller instead */
    public function qualityRange(): array
    {
        return match ($this) {
            self::Document => [90, 65],
            // Only a step on the way to a PNG, so nothing visible is lost.
            self::Favicon => [100, 85],
            default => [85, 50],
        };
    }

    /** Documents are viewed as PDF, JPG or PNG only, on a white page. A favicon is chosen as PNG or JPG. */
    public function allowsWebp(): bool
    {
        return $this !== self::Document && $this !== self::Favicon;
    }
}
