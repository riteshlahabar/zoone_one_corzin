<?php

declare(strict_types=1);

namespace App\Actions\Setting\Data;

/**
 * What the business settings screen may state. The logo is passed beside
 * this, never as a path: a stored path is only ever written by the Action.
 */
final readonly class BusinessSettingsData
{
    public function __construct(
        public string $businessName,
        public ?string $supportEmail,
        public ?string $supportPhone,
        public ?string $address,
        public ?string $facebookUrl,
        public ?string $instagramUrl,
        public ?string $xUrl,
        public ?string $youtubeUrl,
        public ?string $whatsappNumber,
        public bool $sellerSignupEnabled,
        public bool $maintenanceEnabled,
        public ?string $maintenanceMessage,
        public int $minListingsToPublish = 5,
        // Requirement 6.15: grace days after a subscription ends (default 3).
        public int $subscriptionGraceDays = 3,
    ) {}

    /** @param  array<string, mixed>  $form  validated screen state */
    public static function fromArray(array $form): self
    {
        $text = fn (string $key): ?string => filled($form[$key] ?? null) ? trim((string) $form[$key]) : null;

        return new self(
            businessName: (string) $text('business_name'),
            supportEmail: $text('support_email'),
            supportPhone: $text('support_phone'),
            address: $text('address'),
            facebookUrl: $text('facebook_url'),
            instagramUrl: $text('instagram_url'),
            xUrl: $text('x_url'),
            youtubeUrl: $text('youtube_url'),
            whatsappNumber: ($n = $text('whatsapp_number')) === null ? null : preg_replace('/\D/', '', $n),
            sellerSignupEnabled: (bool) ($form['seller_signup_enabled'] ?? false),
            maintenanceEnabled: (bool) ($form['maintenance_enabled'] ?? false),
            maintenanceMessage: $text('maintenance_message'),
            minListingsToPublish: max(0, (int) ($form['min_listings_to_publish'] ?? 5)),
            subscriptionGraceDays: max(0, (int) ($form['subscription_grace_days'] ?? 3)),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'business_name' => $this->businessName,
            'support_email' => $this->supportEmail,
            'support_phone' => $this->supportPhone,
            'address' => $this->address,
            'facebook_url' => $this->facebookUrl,
            'instagram_url' => $this->instagramUrl,
            'x_url' => $this->xUrl,
            'youtube_url' => $this->youtubeUrl,
            'whatsapp_number' => $this->whatsappNumber,
            'seller_signup_enabled' => $this->sellerSignupEnabled,
            'maintenance_enabled' => $this->maintenanceEnabled,
            'maintenance_message' => $this->maintenanceMessage,
            'min_listings_to_publish' => $this->minListingsToPublish,
            'subscription_grace_days' => $this->subscriptionGraceDays,
        ];
    }
}
