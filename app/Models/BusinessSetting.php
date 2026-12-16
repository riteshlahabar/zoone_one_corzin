<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** The single row behind Admin → Settings → Business. */
#[Fillable([
    'business_name', 'logo_path', 'support_email', 'support_phone', 'address',
    'facebook_url', 'instagram_url', 'x_url', 'youtube_url', 'whatsapp_number',
    'seller_signup_enabled', 'maintenance_enabled', 'maintenance_message',
    'min_listings_to_publish', 'subscription_grace_days', 'favicon_path',
])]
class BusinessSetting extends Model
{
    public const DEFAULT_MAINTENANCE_MESSAGE = 'We are making a few improvements and will be back shortly. Thank you for your patience.';

    /** The brand's own logo, part of the application. */
    public const BUNDLED_LOGO = 'assets/customer/zoone-one-logo.webp';

    public const DEFAULTS = [
        'business_name' => 'ZOONE ONE',
        'logo_path' => null,
        'support_email' => null,
        'support_phone' => null,
        'address' => null,
        'facebook_url' => null,
        'instagram_url' => null,
        'x_url' => null,
        'youtube_url' => null,
        'whatsapp_number' => null,
        'seller_signup_enabled' => true,
        'maintenance_enabled' => false,
        'maintenance_message' => self::DEFAULT_MAINTENANCE_MESSAGE,
        // Minimum Listings Required to Publish Store (requirement 10, answer 3).
        'min_listings_to_publish' => 5,
        // Consolidated requirements 6.14 and 11.4.
        'subscription_grace_days' => 3,
        'favicon_path' => null,
    ];

    protected function casts(): array
    {
        return ['seller_signup_enabled' => 'boolean', 'maintenance_enabled' => 'boolean', 'min_listings_to_publish' => 'integer', 'subscription_grace_days' => 'integer'];
    }

    public function maintenanceText(): string
    {
        return filled($this->maintenance_message) ? (string) $this->maintenance_message : self::DEFAULT_MAINTENANCE_MESSAGE;
    }

    /** label => URL for every social profile that is set, in footer order. @return array<string, string> */
    public function socialLinks(): array
    {
        $links = [
            'Facebook' => $this->facebook_url,
            'Instagram' => $this->instagram_url,
            'X' => $this->x_url,
            'YouTube' => $this->youtube_url,
            'WhatsApp' => filled($this->whatsapp_number) ? 'https://wa.me/'.$this->whatsapp_number : null,
        ];

        return array_filter($links, fn (?string $url): bool => filled($url));
    }

    /** The uploaded logo, or the bundled one until there is one. */
    public function logoUrl(): string
    {
        return $this->logo_path ? route('customer.brand.logo') : asset(self::BUNDLED_LOGO);
    }
}
