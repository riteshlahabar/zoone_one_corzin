<?php

declare(strict_types=1);

namespace Modules\Admin\Setting\Livewire;

use App\Actions\Setting\Data\BusinessSettingsData;
use App\Actions\Setting\Data\PictureChange;
use App\Actions\Setting\SaveBusinessSettingsAction;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\BusinessSetting;
use App\Pictures\PictureStore;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Support\BrandImages;
use Livewire\Attributes\Layout;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Admin → Settings → Business: the storefront's name, logo, contact, social
 * links, and the seller-signup and maintenance switches. One row, cached;
 * the storefront reads it through BusinessSettingRepository.
 */
#[Layout('cuba.layouts.master')]
class BusinessSettingsForm extends ResourceForm
{
    use WithGuardedUploads;

    /** Kept outside $form: a file upload binds to its own property. */
    public ?TemporaryUploadedFile $logo = null;

    /** Requirement 11.4: the favicon is the other editable branding image. */
    public ?TemporaryUploadedFile $favicon = null;

    /** The website footer only; without one the footer shows $logo. */
    public ?TemporaryUploadedFile $footerLogo = null;

    public bool $hasLogo = false;

    public bool $hasFavicon = false;

    public bool $hasFooterLogo = false;

    /** @var array{logo: bool, favicon: bool, footerLogo: bool} ticked by Remove: cleared and its file deleted on save */
    public array $removeImages = ['logo' => false, 'favicon' => false, 'footerLogo' => false];

    public function mount(BusinessSettingRepositoryContract $settings): void
    {
        $row = $settings->current();
        $this->form = $this->blankForm();
        $this->hasLogo = filled($row->logo_path);
        $this->hasFavicon = filled($row->favicon_path);
        $this->hasFooterLogo = BrandImages::hasFooterLogo();
        $this->fillForm([
            ...$row->only(array_keys(BusinessSetting::DEFAULTS)),
            'seller_signup_enabled' => (bool) $row->seller_signup_enabled,
            'maintenance_enabled' => (bool) $row->maintenance_enabled,
            'maintenance_message' => $row->maintenanceText(),
        ]);
    }

    protected function formConfig(): FormConfig
    {
        return FormConfig::make('Business settings')
            ->subtitle('What customers see in the storefront header, footer and Help & Support.')
            ->section('Business', [
                Field::text('business_name', 'Business name')->required()->fullWidth(),
                Field::view('logo', 'Logo', 'crud.image-field')->width(6)
                    ->hint('Optional. PNG, JPG or WebP. '.PictureStore::HINT.' Shown on the storefront, both panels and the sign-in pages; without one the ZOONE ONE logo is used.'),
                Field::view('footerLogo', 'Footer logo', 'crud.image-field')->width(6)
                    ->hint('Optional. PNG, JPG or WebP. '.PictureStore::HINT.' Shown only in the website footer, which is dark; without one the logo is used there.'),
                Field::view('favicon', 'Favicon', 'crud.image-field')->width(6)
                    ->hint('Optional. PNG or JPG up to 10 MB. We turn it into a square icon automatically; a square picture of 192 px or more looks best. Shown in browser tabs; without one the ZOONE ONE icon is used.'),
                Field::textarea('address', 'Address')->rows(2),
            ], 'Currency (INR) and timezone (IST) are fixed.', 'fa-solid fa-store')
            ->section('Support contact', [
                Field::email('support_email', 'Support email')->width(6)->placeholder('support@yourdomain.in'),
                Field::text('support_phone', 'Support phone')->width(6)->placeholder('+91 98765 43210'),
            ], 'Shown in the footer and on Help & Support. Leave blank to hide.', 'fa-solid fa-headset')
            ->section('Social links', [
                Field::text('facebook_url', 'Facebook')->width(6)->placeholder('https://facebook.com/yourpage'),
                Field::text('instagram_url', 'Instagram')->width(6)->placeholder('https://instagram.com/yourhandle'),
                Field::text('x_url', 'X (Twitter)')->width(6)->placeholder('https://x.com/yourhandle'),
                Field::text('youtube_url', 'YouTube')->width(6)->placeholder('https://youtube.com/@yourchannel'),
                Field::text('whatsapp_number', 'WhatsApp number')->width(6)->placeholder('919876543210')
                    ->hint('With country code. Opens a WhatsApp chat.'),
            ], 'Each link shows in the footer only when it is filled in.', 'fa-solid fa-share-nodes')
            ->section('Store publishing', [
                Field::number('min_listings_to_publish', 'Minimum Listings Required to Publish Store')->required()->width(6)
                    ->hint('One minimum for Product, Food, Service and Lodging stores. Counted per store: complete listings of its own type.'),
                Field::number('subscription_grace_days', 'Subscription grace period')->required()->width(6)->suffix('days')
                    ->hint('After a store\'s subscription ends it stays published this many days, then is unpublished. Default 3.'),
            ], 'A seller can publish a store only once it has this many listings.', 'fa-solid fa-store')
            ->section('Switches', [
                Field::checkbox('seller_signup_enabled', 'Seller self-signup open')->width(6)
                    ->hint('Off: /seller/register shows a "registrations closed" message.'),
                Field::checkbox('maintenance_enabled', 'Storefront maintenance page')->width(6)
                    ->hint('On: customers see the message below. Admin and seller panels keep working.'),
                Field::textarea('maintenance_message', 'Maintenance message')->rows(2),
            ], null, 'fa-solid fa-toggle-on')
            ->submitLabel('Save settings')
            ->cancelRoute('admin.setting.index');
    }

    /** A newly picked logo cancels a pending Remove. */
    public function updatedLogo(): void
    {
        $this->removeImages['logo'] = false;
    }

    public function updatedFavicon(): void
    {
        $this->removeImages['favicon'] = false;
    }

    public function updatedFooterLogo(): void
    {
        $this->removeImages['footerLogo'] = false;
    }

    /** @return array{model: string, saved: ?string, removeFlag: ?string, shape: string, fit: string, accept?: string} for crud.image-field */
    public function imageFieldState(string $key): array
    {
        if ($key === 'favicon') {
            return [
                'model' => 'favicon',
                'saved' => $this->hasFavicon ? BrandImages::faviconUrl() : null,
                'removeFlag' => $this->hasFavicon ? 'removeImages.favicon' : null,
                'fit' => 'contain',
                'accept' => 'image/png,image/jpeg',
                'shape' => 'width:32px;height:32px',
            ];
        }

        if ($key === 'footerLogo') {
            return [
                'model' => 'footerLogo',
                'saved' => $this->hasFooterLogo ? BrandImages::footerLogoUrl() : null,
                'removeFlag' => $this->hasFooterLogo ? 'removeImages.footerLogo' : null,
                'fit' => 'contain',
                // On the footer's own colour, so a white logo can be seen here too.
                'shape' => 'max-height:48px;max-width:180px;width:auto;height:48px;background:#0D1644',
            ];
        }

        return [
            'model' => 'logo',
            'saved' => $this->hasLogo ? BrandImages::logoUrl() : null,
            'removeFlag' => $this->hasLogo ? 'removeImages.logo' : null,
            'fit' => 'contain',
            'shape' => 'max-height:48px;max-width:180px;width:auto;height:48px',
        ];
    }

    protected function uploadLimits(): array
    {
        return [
            'logo' => BusinessSettingsRules::LOGO_MAX_KILOBYTES,
            'footerLogo' => BusinessSettingsRules::LOGO_MAX_KILOBYTES,
            'favicon' => BusinessSettingsRules::FAVICON_MAX_KILOBYTES,
        ];
    }

    protected function rules(): array
    {
        return BusinessSettingsRules::rules();
    }

    protected function validationMessages(): array
    {
        return BusinessSettingsRules::messages();
    }

    protected function persist(): ?string
    {
        app(SaveBusinessSettingsAction::class)->handle(
            BusinessSettingsData::fromArray($this->form),
            $this->logo,
            (bool) $this->removeImages['logo'],
            $this->favicon,
            (bool) $this->removeImages['favicon'],
            new PictureChange($this->footerLogo, (bool) $this->removeImages['footerLogo']),
        );

        session()->flash('success', 'Business settings saved. The site uses them straight away.');

        return route('admin.setting.business');
    }
}
