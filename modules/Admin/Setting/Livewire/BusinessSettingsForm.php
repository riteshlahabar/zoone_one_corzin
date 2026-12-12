<?php

declare(strict_types=1);

namespace Modules\Admin\Setting\Livewire;

use App\Actions\Setting\Data\BusinessSettingsData;
use App\Actions\Setting\SaveBusinessSettingsAction;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\BusinessSetting;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use Livewire\Attributes\Layout;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Features\SupportFileUploads\WithFileUploads;

/**
 * Admin → Settings → Business: the storefront's name, logo, contact, social
 * links, and the seller-signup and maintenance switches. One row, cached;
 * the storefront reads it through BusinessSettingRepository.
 */
#[Layout('cuba.layouts.master')]
class BusinessSettingsForm extends ResourceForm
{
    use WithFileUploads;

    /** Kept outside $form: a file upload binds to its own property. */
    public ?TemporaryUploadedFile $logo = null;

    public bool $hasLogo = false;

    /** @var array{logo: bool} ticked by Remove: the logo is cleared and its file deleted on save */
    public array $removeImages = ['logo' => false];

    public function mount(BusinessSettingRepositoryContract $settings): void
    {
        $row = $settings->current();
        $this->form = $this->blankForm();
        $this->hasLogo = filled($row->logo_path);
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
                Field::text('business_name', 'Business name')->required()->width(6),
                Field::view('logo', 'Logo', 'crud.image-field')->width(6)
                    ->hint('Optional. PNG, JPG or WebP, up to 1 MB. Without a logo the storefront shows the business name.'),
                Field::textarea('address', 'Address')->rows(2),
            ], null, 'fa-solid fa-store')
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
                    ->hint('One minimum for Product, Food and Service stores. Counted per store: complete listings of its own type.'),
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

    /** @return array{model: string, saved: ?string, removeFlag: ?string, shape: string} for crud.image-field */
    public function imageFieldState(string $key): array
    {
        return [
            'model' => 'logo',
            'saved' => $this->hasLogo ? route('customer.brand.logo') : null,
            'removeFlag' => $this->hasLogo ? 'removeImages.logo' : null,
            'shape' => 'max-height:48px;max-width:180px;width:auto;height:48px',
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
        );

        session()->flash('success', 'Business settings saved. The storefront uses them straight away.');

        return route('admin.setting.business');
    }
}
