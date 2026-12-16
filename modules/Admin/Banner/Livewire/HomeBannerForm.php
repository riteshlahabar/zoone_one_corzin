<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Actions\Banner\Data\HomeBannerData;
use App\Actions\Banner\SaveHomeBannerAction;
use App\Enums\HomeBannerLinkType;
use App\Exceptions\PictureRefusedException;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Models\HomeBanner;
use App\Pictures\PictureStore;
use App\Repositories\Contracts\BannerLinkTargetRepositoryContract;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use RuntimeException;

/** Create or edit one home hero banner: desktop + optional mobile image, link, order, on/off. */
#[Layout('cuba.layouts.master')]
class HomeBannerForm extends ResourceForm
{
    use WithGuardedUploads;

    #[Locked]
    public ?int $bannerId = null;

    #[Locked]
    public ?string $currentImageUrl = null;

    #[Locked]
    public ?string $currentMobileImageUrl = null;

    /** @var array{mobile_image: bool} ticked by Remove: cleared and its file deleted on save */
    public array $removeImages = ['mobile_image' => false];

    public function mount(?int $id = null): void
    {
        $this->form = [
            'image' => null, 'mobile_image' => null, 'link_type' => HomeBannerLinkType::None->value,
            'link_target_id' => '', 'link_url' => '', 'sort_order' => '0', 'is_active' => true,
        ];

        if ($id === null) {
            return;
        }

        $banner = app(HomeBannerRepositoryContract::class)->find($id) ?? abort(404);
        $this->bannerId = (int) $banner->id;
        $this->currentImageUrl = $banner->imageUrl();
        $this->currentMobileImageUrl = $banner->mobileImageUrl();
        $this->form = [...$this->form, ...$this->valuesOf($banner)];
    }

    /** A new link type starts with a blank target; a new mobile file cancels Remove. */
    public function updatedForm(mixed $value, string $key): void
    {
        if ($key === 'mobile_image') {
            $this->removeImages['mobile_image'] = false;
        }

        if ($key === 'link_type') {
            $this->form['link_target_id'] = '';
            $this->form['link_url'] = '';
            $this->resetValidation(['form.link_target_id', 'form.link_url']);
        }
    }

    protected function formConfig(): FormConfig
    {
        $type = HomeBannerLinkType::tryFrom((string) ($this->form['link_type'] ?? '')) ?? HomeBannerLinkType::None;
        $images = [
            Field::view('image', 'Desktop image', 'crud.image-field')->required($this->bannerId === null)->width(6)
                ->hint('JPG, PNG or WebP. '.PictureStore::HINT.' Recommended '.HomeBannerRules::RECOMMENDED_SIZE.', at least '.implode(' × ', HomeBannerRules::MIN_SIZE).' px. The hero crops to fill its frame, so keep the main subject in the middle.'),
            Field::view('mobile_image', 'Mobile image', 'crud.image-field')->width(6)
                ->hint('Optional. JPG, PNG or WebP. '.PictureStore::HINT.' Recommended '.HomeBannerRules::RECOMMENDED_MOBILE_SIZE.', at least '.implode(' × ', HomeBannerRules::MIN_MOBILE_SIZE).' px. Phones show it instead of the desktop image; keep the main subject in the middle.'),
        ];

        return FormConfig::make($this->bannerId ? 'Edit banner' : 'New banner')
            ->subtitle('Active banners show in the home page hero, lowest display order first. The first three fill the three hero slides.')
            ->section('Images', $images, null, 'fa-solid fa-image')
            ->section('Details', [
                Field::number('sort_order', 'Display order')->required()->width(3)->step('1')->hint('Lower shows first.'),
                Field::checkbox('is_active', 'Active')->width(3),
            ], null, 'fa-solid fa-sliders')
            ->section('Link', [
                Field::view('link_type', 'Link type', 'admin::banner.link-type-field')->required()->width(4),
                ...$this->targetFields($type),
            ], 'Where a shopper goes on clicking the banner.', 'fa-solid fa-link')
            ->submitLabel($this->bannerId ? 'Save changes' : 'Create banner')
            ->cancelRoute('admin.banner.index');
    }

    protected function uploadLimits(): array
    {
        return ['form.image' => SaveHomeBannerAction::MAX_KILOBYTES, 'form.mobile_image' => SaveHomeBannerAction::MAX_KILOBYTES];
    }

    protected function rules(): array
    {
        return HomeBannerRules::rules($this->bannerId === null);
    }

    protected function validationMessages(): array
    {
        return HomeBannerRules::messages();
    }

    protected function persist(): ?string
    {
        $banner = $this->bannerId === null ? null : app(HomeBannerRepositoryContract::class)->find($this->bannerId);
        $image = $this->form['image'] instanceof UploadedFile ? $this->form['image'] : null;
        $mobile = $this->form['mobile_image'] instanceof UploadedFile ? $this->form['mobile_image'] : null;

        try {
            app(SaveHomeBannerAction::class)->handle(
                HomeBannerData::fromArray($this->form), $image, $banner, $mobile, (bool) $this->removeImages['mobile_image'],
            );
        } catch (PictureRefusedException $e) {
            // Shown under the image it is about (WithGuardedUploads).
            throw $e;
        } catch (RuntimeException $e) {
            $this->addError('form.image', $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', 'Banner saved. The home page shows it straight away.');

        return route('admin.banner.index');
    }

    /**
     * crud.image-field state: the desktop image can only be replaced (a banner
     * always has one); the mobile image can also be removed.
     *
     * @return array{model: string, saved: ?string, removeFlag: ?string, shape: string}
     */
    public function imageFieldState(string $key): array
    {
        return $key === 'mobile_image'
            ? ['model' => 'form.mobile_image', 'saved' => $this->currentMobileImageUrl,
                'removeFlag' => 'removeImages.mobile_image', 'shape' => 'width:120px;height:90px']
            : ['model' => 'form.image', 'saved' => $this->currentImageUrl, 'removeFlag' => null, 'shape' => 'width:160px;height:120px'];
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
            ->placeholder($options === [] ? 'Nothing available to link to' : 'Choose…')
            ->searchable(strtolower($type->label()))];
    }

    /** @return array<string, mixed> */
    private function valuesOf(HomeBanner $banner): array
    {
        return [
            'link_type' => $banner->link_type->value,
            'link_target_id' => $banner->link_target_id === null ? '' : (string) $banner->link_target_id,
            'link_url' => (string) $banner->link_url,
            'sort_order' => (string) $banner->sort_order,
            'is_active' => (bool) $banner->is_active,
        ];
    }
}
