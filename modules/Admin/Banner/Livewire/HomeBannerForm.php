<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Actions\Banner\Data\HomeBannerData;
use App\Actions\Banner\SaveHomeBannerAction;
use App\Enums\HomeBannerLinkType;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\HomeBanner;
use App\Repositories\Contracts\BannerLinkTargetRepositoryContract;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Support\IstDate;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use RuntimeException;

/** Create or edit one home hero banner. */
#[Layout('cuba.layouts.master')]
class HomeBannerForm extends ResourceForm
{
    use WithFileUploads;

    #[Locked]
    public ?int $bannerId = null;

    #[Locked]
    public ?string $currentImageUrl = null;

    public function mount(?int $id = null): void
    {
        $this->form = [
            'image' => null, 'title' => '', 'link_type' => HomeBannerLinkType::None->value,
            'link_target_id' => '', 'link_url' => '', 'sort_order' => '0', 'is_active' => true,
            'starts_at' => '', 'ends_at' => '',
        ];

        if ($id === null) {
            return;
        }

        $banner = app(HomeBannerRepositoryContract::class)->find($id) ?? abort(404);
        $this->bannerId = (int) $banner->id;
        $this->currentImageUrl = $banner->imageUrl();
        $this->form = [...$this->form, ...$this->valuesOf($banner)];
    }

    /** A new link type starts with a blank target. */
    public function updatedForm(mixed $value, string $key): void
    {
        if ($key === 'link_type') {
            $this->form['link_target_id'] = '';
            $this->form['link_url'] = '';
            $this->resetValidation(['form.link_target_id', 'form.link_url']);
        }
    }

    protected function formConfig(): FormConfig
    {
        $type = HomeBannerLinkType::tryFrom((string) ($this->form['link_type'] ?? '')) ?? HomeBannerLinkType::None;
        $image = [];

        if ($this->currentImageUrl !== null) {
            $image[] = Field::view('current_image', 'Current image', 'admin::banner.current-image')->width(4);
        }

        // A saved image is locked: it can be replaced, never removed.
        $image[] = Field::file('image', 'Banner image')
            ->hasImage($this->currentImageUrl !== null || $this->form['image'] instanceof UploadedFile)
            ->required($this->bannerId === null)->width($this->bannerId ? 8 : 12)
            ->hint('JPG, PNG or WebP, up to 2 MB. Recommended '.HomeBannerRules::RECOMMENDED_SIZE.'; the hero crops to fill its frame.'
                .($this->bannerId ? ' Leave empty to keep the current image.' : ''));

        return FormConfig::make($this->bannerId ? 'Edit banner' : 'New banner')
            ->subtitle('Active banners show in the home page hero, lowest sort order first. The first three fill the three hero slides.')
            ->section('Image', $image, null, 'fa-solid fa-image')
            ->section('Details', [
                Field::text('title', 'Title')->width(6)->placeholder('Diwali deals near you')
                    ->hint('Optional. Used as the image\'s alt text. Up to 80 characters.'),
                Field::number('sort_order', 'Sort order')->required()->width(3)->step('1')->hint('Lower shows first.'),
                Field::checkbox('is_active', 'Active')->width(3),
                Field::dateTime('starts_at', 'Starts (IST)')->width(6)->hint('Optional. Empty = from now.'),
                Field::dateTime('ends_at', 'Ends (IST)')->width(6)->hint('Optional. Empty = no end.'),
            ], null, 'fa-solid fa-sliders')
            ->section('Link', [
                Field::view('link_type', 'Link type', 'admin::banner.link-type-field')->required()->width(4),
                ...$this->targetFields($type),
            ], 'Where a shopper goes on clicking the banner.', 'fa-solid fa-link')
            ->submitLabel($this->bannerId ? 'Save changes' : 'Create banner')
            ->cancelRoute('admin.banner.index');
    }

    protected function rules(): array
    {
        return HomeBannerRules::rules($this->bannerId === null, filled($this->form['starts_at'] ?? null));
    }

    protected function validationMessages(): array
    {
        return HomeBannerRules::messages();
    }

    protected function persist(): ?string
    {
        $banner = $this->bannerId === null ? null : app(HomeBannerRepositoryContract::class)->find($this->bannerId);
        $image = $this->form['image'] instanceof UploadedFile ? $this->form['image'] : null;

        try {
            app(SaveHomeBannerAction::class)->handle(HomeBannerData::fromArray($this->form), $image, $banner);
        } catch (RuntimeException $e) {
            $this->addError('form.image', $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', 'Banner saved. The home page shows it straight away.');

        return route('admin.banner.index');
    }

    /** @return list<Field> */
    private function targetFields(HomeBannerLinkType $type): array
    {
        if ($type === HomeBannerLinkType::Url) {
            return [Field::text('link_url', 'Link URL')->required()->width(8)
                ->placeholder('https://example.com/sale or /offers')
                ->hint('A full http(s) address, or a page on this site starting with /.')];
        }

        if (! $type->needsTarget()) {
            return [];
        }

        $options = app(BannerLinkTargetRepositoryContract::class)->options($type);

        return [Field::select('link_target_id', $type->label(), $options)->required()->width(8)
            ->placeholder($options === [] ? 'Nothing available to link to' : 'Choose…')];
    }

    /** @return array<string, mixed> */
    private function valuesOf(HomeBanner $banner): array
    {
        return [
            'title' => (string) $banner->title,
            'link_type' => $banner->link_type->value,
            'link_target_id' => $banner->link_target_id === null ? '' : (string) $banner->link_target_id,
            'link_url' => (string) $banner->link_url,
            'sort_order' => (string) $banner->sort_order,
            'is_active' => (bool) $banner->is_active,
            'starts_at' => IstDate::forInput($banner->starts_at, true),
            'ends_at' => IstDate::forInput($banner->ends_at, true),
        ];
    }
}
