<?php

declare(strict_types=1);

namespace Modules\Admin\Banner\Livewire;

use App\Actions\Banner\SaveHomeBannerAction;
use App\Actions\Banner\SavePageBannerAction;
use App\Enums\PageBannerPage;
use App\Exceptions\PictureRefusedException;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Livewire\Crud\Config\Field;
use App\Livewire\Crud\Config\FormConfig;
use App\Livewire\Crud\ResourceForm;
use App\Pictures\PictureStore;
use App\Repositories\Contracts\PageBannerRepositoryContract;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use RuntimeException;

/** Edit one landing page's top banner: desktop image, optional mobile image, on/off. */
#[Layout('cuba.layouts.master')]
final class PageBannerForm extends ResourceForm
{
    use WithGuardedUploads;

    #[Locked]
    public string $pageKey = '';

    #[Locked]
    public ?string $currentImageUrl = null;

    #[Locked]
    public ?string $currentMobileImageUrl = null;

    /** @var array{image: bool, mobile_image: bool} ticked by Remove: cleared and its file deleted on save */
    public array $removeImages = ['image' => false, 'mobile_image' => false];

    public function mount(string $page): void
    {
        $chosen = PageBannerPage::tryFrom($page) ?? abort(404);
        $banner = app(PageBannerRepositoryContract::class)->find($chosen);

        $this->pageKey = $chosen->value;
        $this->currentImageUrl = $banner?->imageUrl();
        $this->currentMobileImageUrl = $banner?->mobileImageUrl();
        // A page set up for the first time is meant to show its banner.
        $this->form = ['image' => null, 'mobile_image' => null, 'is_active' => $banner === null || $banner->is_active];
    }

    /** A new file cancels Remove. */
    public function updatedForm(mixed $value, string $key): void
    {
        if (array_key_exists($key, $this->removeImages)) {
            $this->removeImages[$key] = false;
        }
    }

    protected function formConfig(): FormConfig
    {
        $page = PageBannerPage::from($this->pageKey);
        $hasSearch = $page !== PageBannerPage::Categories;
        $file = 'JPG, PNG or WebP. '.PictureStore::HINT;

        return FormConfig::make($page->label().' banner')
            ->subtitle("The image at the top of the {$page->label()} page, shown without any text over it.".($hasSearch ? " Only the page's search box stays on it." : ''))
            ->section('Images', [
                Field::view('image', 'Desktop image', 'crud.image-field')->required((bool) ($this->form['is_active'] ?? false))->width(6)
                    ->hint($file.' Recommended '.PageBannerRules::RECOMMENDED_SIZE.', at least '.implode(' × ', PageBannerRules::MIN_SIZE)
                        .' px. '.($hasSearch ? 'The search box sits at the bottom left on computers, so keep words out of the lowest quarter there.' : 'The whole picture is shown.')),
                Field::view('mobile_image', 'Mobile image', 'crud.image-field')->width(6)
                    ->hint('Optional. '.$file.' Recommended '.PageBannerRules::RECOMMENDED_MOBILE_SIZE.', at least '.implode(' × ', PageBannerRules::MIN_MOBILE_SIZE)
                        .' px. Phones show it instead of the desktop image'.($hasSearch ? ', with the search box across the bottom.' : '.')),
            ], null, 'fa-solid fa-image')
            ->section('Status', [
                Field::checkbox('is_active', 'Active')->live()->width(12)->hint('Off: the page shows its own colours. The images are kept.'),
            ], null, 'fa-solid fa-sliders')
            ->submitLabel('Save changes')
            ->cancelRoute('admin.page-banner.index');
    }

    protected function uploadLimits(): array
    {
        return ['form.image' => SaveHomeBannerAction::MAX_KILOBYTES, 'form.mobile_image' => SaveHomeBannerAction::MAX_KILOBYTES];
    }

    protected function rules(): array
    {
        $hasSaved = $this->currentImageUrl !== null && ! $this->removeImages['image'];

        return PageBannerRules::rules((bool) $this->form['is_active'] && ! $hasSaved);
    }

    protected function validationMessages(): array
    {
        return PageBannerRules::messages();
    }

    protected function persist(): ?string
    {
        $page = PageBannerPage::from($this->pageKey);
        $image = $this->form['image'] instanceof UploadedFile ? $this->form['image'] : null;
        $mobile = $this->form['mobile_image'] instanceof UploadedFile ? $this->form['mobile_image'] : null;

        try {
            $banner = app(SavePageBannerAction::class)->handle(
                $page, (bool) $this->form['is_active'], $image, $mobile, (bool) $this->removeImages['image'], (bool) $this->removeImages['mobile_image'],
            );
        } catch (PictureRefusedException $e) {
            // Shown under the image it is about (WithGuardedUploads).
            throw $e;
        } catch (RuntimeException $e) {
            $this->addError('form.image', $e->getMessage());
            $this->focusFirstInvalid();

            return null;
        }

        session()->flash('success', $banner->is_active
            ? "{$page->label()} banner saved. The page shows it straight away."
            : "{$page->label()} banner saved. It is off, so the page shows its own colours.");

        return route('admin.page-banner.index');
    }

    /**
     * crud.image-field state. The preview has the hero's own proportions.
     *
     * @return array{model: string, saved: ?string, removeFlag: string, shape: string}
     */
    public function imageFieldState(string $key): array
    {
        return $key === 'mobile_image'
            ? ['model' => 'form.mobile_image', 'saved' => $this->currentMobileImageUrl, 'removeFlag' => 'removeImages.mobile_image', 'shape' => 'width:120px;height:120px']
            : ['model' => 'form.image', 'saved' => $this->currentImageUrl, 'removeFlag' => 'removeImages.image', 'shape' => 'width:284px;max-width:100%;height:80px'];
    }
}
