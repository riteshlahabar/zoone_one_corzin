<?php

declare(strict_types=1);

namespace Modules\Seller\Marketing\Livewire\Concerns;

use App\Actions\Coupon\SaveCouponImageAction;
use App\Livewire\Concerns\SavesPicturesWithRecord;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Livewire\Crud\Config\Field;
use App\Models\Coupon;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Rules\MinImageSize;
use App\Rules\ProcessablePicture;
use App\Support\OfferImagePath;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;

/**
 * The optional offer image on CouponForm: upload into form.image, preview,
 * replace or remove (rule 5), through crud.image-field.
 * Nothing is stored until the form is saved; the file is validated here by
 * mime and size and re-checked by SaveCouponImageAction.
 */
trait HandlesCouponImage
{
    use SavesPicturesWithRecord, WithGuardedUploads;

    /** URL of the saved image on an edited coupon; set on mount only. */
    #[Locked]
    public ?string $currentImageUrl = null;

    /** @var array{image: bool} ticked by Remove: cleared and the file deleted on save */
    public array $removeImages = ['image' => false];

    protected function imageField(): Field
    {
        return Field::view('image', 'Offer image', 'crud.image-field')->fullWidth()
            ->hint('Optional. Landscape, '.SaveCouponImageAction::RECOMMENDED.' recommended, at least '.implode(' × ', SaveCouponImageAction::MIN_SIZE).' px. JPG, PNG or WebP. '.PictureStore::HINT);
    }

    protected function loadImage(?Coupon $coupon): void
    {
        $this->currentImageUrl = $coupon?->imageUrl();
    }

    /** @return array{model: string, saved: ?string, removeFlag: string, shape: string} for crud.image-field */
    public function imageFieldState(string $key): array
    {
        return ['model' => 'form.image', 'saved' => $this->currentImageUrl,
            'removeFlag' => 'removeImages.image', 'shape' => 'width:240px;height:120px'];
    }

    /** The picked file, if a valid temporary upload is in the form. */
    public function pickedImage(): ?UploadedFile
    {
        $image = $this->form['image'] ?? null;

        return $image instanceof UploadedFile ? $image : null;
    }

    protected function uploadLimits(): array
    {
        return ['form.image' => SaveCouponImageAction::MAX_KILOBYTES];
    }

    /** @return array<string, list<mixed>> */
    protected function imageRules(): array
    {
        return [
            'form.image' => ['nullable', 'image', 'mimes:'.implode(',', OfferImagePath::EXTENSIONS), 'max:'.SaveCouponImageAction::MAX_KILOBYTES,
                new MinImageSize(...SaveCouponImageAction::MIN_SIZE, label: 'The offer image'), new ProcessablePicture(PicturePurpose::Coupon)],
        ];
    }

    /** @return array<string, string> */
    protected function imageMessages(): array
    {
        return [
            'form.image.image' => 'The offer image must be a picture: upload a JPG, PNG or WebP image.',
            'form.image.mimes' => 'Upload the offer image as a JPG, PNG or WebP image.',
            'form.image.max' => 'The offer image must be 10 MB or smaller.',
        ];
    }

    protected function saveImage(int $sellerId, Coupon $coupon): void
    {
        app(SaveCouponImageAction::class)->handle($sellerId, $coupon, $this->pickedImage(), (bool) $this->removeImages['image']);
    }
}
