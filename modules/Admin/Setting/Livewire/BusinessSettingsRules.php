<?php

declare(strict_types=1);

namespace Modules\Admin\Setting\Livewire;

use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Rules\ProcessablePicture;

/** Validation for Admin → Settings → Business, one message per field and rule. */
final class BusinessSettingsRules
{
    public const LOGO_MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    public const FAVICON_MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        $url = fn (string $host): array => ['nullable', 'url:https', 'max:255', 'regex:#^https://([a-z0-9-]+\.)*'.$host.'/#i'];
        // No SVG: an SVG can carry script, and the logos are served from this origin.
        $logo = ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'mimetypes:image/png,image/jpeg,image/webp', 'max:'.self::LOGO_MAX_KILOBYTES, new ProcessablePicture(PicturePurpose::BusinessLogo)];

        return [
            'form.min_listings_to_publish' => ['required', 'integer', 'min:0', 'max:1000'],
            'form.subscription_grace_days' => ['required', 'integer', 'min:0', 'max:60'],
            'form.business_name' => ['required', 'string', 'max:80'],
            'form.support_email' => ['nullable', 'email', 'max:150'],
            'form.support_phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{6,18}$/'],
            'form.address' => ['nullable', 'string', 'max:500'],
            'form.facebook_url' => $url('facebook\.com'),
            'form.instagram_url' => $url('instagram\.com'),
            'form.x_url' => $url('(x|twitter)\.com'),
            'form.youtube_url' => $url('(youtube\.com|youtu\.be)'),
            'form.whatsapp_number' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{10,15}$/'],
            'form.seller_signup_enabled' => ['boolean'],
            'form.maintenance_enabled' => ['boolean'],
            'form.maintenance_message' => ['nullable', 'string', 'max:500'],
            'logo' => $logo,
            'footerLogo' => $logo,
            'favicon' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'mimetypes:image/png,image/jpeg', 'max:'.self::FAVICON_MAX_KILOBYTES, 'dimensions:min_width=16,min_height=16', new ProcessablePicture(PicturePurpose::Favicon)],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        $social = fn (string $key, string $site, string $example): array => [
            "form.{$key}.url" => "Enter the full {$site} link starting with https://, e.g. {$example}.",
            "form.{$key}.max" => "Keep the {$site} link under 255 characters.",
            "form.{$key}.regex" => "This does not look like a {$site} link, e.g. {$example}.",
        ];

        return [
            'form.min_listings_to_publish.required' => 'Enter the minimum number of listings, such as 5.',
            'form.min_listings_to_publish.integer' => 'Enter a whole number, such as 5, 10 or 20.',
            'form.min_listings_to_publish.min' => 'The minimum cannot be negative.',
            'form.min_listings_to_publish.max' => 'Keep the minimum at 1000 or fewer.',
            'form.subscription_grace_days.*' => 'Enter the grace period as 0 to 60 days.',
            'form.business_name.required' => 'Enter the business name shown on the storefront.',
            'form.business_name.max' => 'Keep the business name under 80 characters.',
            'form.support_email.email' => 'Enter a valid support email, e.g. support@yourdomain.in.',
            'form.support_email.max' => 'Keep the support email under 150 characters.',
            'form.support_phone.regex' => 'Enter a phone number with digits, spaces or hyphens, e.g. +91 98765 43210.',
            'form.support_phone.max' => 'Keep the phone number under 20 characters.',
            'form.address.max' => 'Keep the address under 500 characters.',
            ...$social('facebook_url', 'Facebook', 'https://facebook.com/yourpage'),
            ...$social('instagram_url', 'Instagram', 'https://instagram.com/yourhandle'),
            ...$social('x_url', 'X', 'https://x.com/yourhandle'),
            ...$social('youtube_url', 'YouTube', 'https://youtube.com/@yourchannel'),
            'form.whatsapp_number.regex' => 'Enter the WhatsApp number with country code, 10–15 digits, e.g. 919876543210.',
            'form.maintenance_message.max' => 'Keep the maintenance message under 500 characters.',
            'logo.file' => 'The logo did not upload. Choose the file again.',
            'logo.image' => 'The logo must be an image.',
            'logo.mimes' => 'The logo must be a PNG, JPG or WebP file.',
            'logo.mimetypes' => 'The logo must be a PNG, JPG or WebP file.',
            'logo.max' => 'The logo must be 10 MB or smaller.',
            'footerLogo.file' => 'The footer logo did not upload. Choose the file again.',
            'footerLogo.image' => 'The footer logo must be an image.',
            'footerLogo.mimes' => 'The footer logo must be a PNG, JPG or WebP file.',
            'footerLogo.mimetypes' => 'The footer logo must be a PNG, JPG or WebP file.',
            'footerLogo.max' => 'The footer logo must be 10 MB or smaller.',
            'favicon.file' => 'The favicon did not upload. Choose the file again.',
            'favicon.image' => 'The favicon must be a PNG or JPG image.',
            'favicon.mimes' => 'The favicon must be a PNG or JPG file.',
            'favicon.mimetypes' => 'The favicon must be a PNG or JPG file.',
            'favicon.max' => 'The favicon must be 10 MB or smaller.',
            'favicon.dimensions' => 'The favicon must be at least 16 pixels on each side.',
        ];
    }
}
