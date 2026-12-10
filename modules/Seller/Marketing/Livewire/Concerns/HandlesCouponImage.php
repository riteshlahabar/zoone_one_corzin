<?php

declare(strict_types=1);

namespace Modules\Seller\Marketing\Livewire\Concerns;

use App\Actions\Coupon\SaveCouponImageAction;
use App\Livewire\Crud\Config\Field;
use App\Models\Coupon;
use App\Support\OfferImagePath;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;

/**
 * The optional offer image on CouponForm: upload into form.image, preview,
 * replace, remove. Nothing is stored until the form is saved; the file is
 * validated here by mime and size and re-checked by SaveCouponImageAction.
 */
trait HandlesCouponImage
{
    use WithFileUploads;

    /** URL of the saved image on an edited coupon; set on mount only. */
    #[Locked]
    public ?string $currentImageUrl = null;

    protected function imageField(): Field
    {
        return Field::view('image', 'Offer image', 'seller-marketing::coupon-image')->fullWidth()
            ->hint('Optional. Landscape, '.SaveCouponImageAction::RECOMMENDED.' recommended. JPG, PNG or WebP, up to 2 MB.');
    }

    protected function loadImage(?Coupon $coupon): void
    {
        $this->form['remove_image'] = false;
        $this->currentImageUrl = $coupon?->imageUrl();
    }

    /** Drops a picked file and marks the saved one for removal on save. */
    public function removeImage(): void
    {
        $this->form['image'] = null;
        $this->form['remove_image'] = $this->currentImageUrl !== null;
        $this->resetValidation('form.image');
    }

    public function undoRemoveImage(): void
    {
        $this->form['remove_image'] = false;
    }

    /** The picked file, if a valid temporary upload is in the form. */
    public function pickedImage(): ?UploadedFile
    {
        $image = $this->form['image'] ?? null;

        return $image instanceof UploadedFile ? $image : null;
    }

    /** @return array<string, list<string>> */
    protected function imageRules(): array
    {
        return [
            'form.image' => ['nullable', 'image', 'mimes:'.implode(',', OfferImagePath::EXTENSIONS), 'max:'.SaveCouponImageAction::MAX_KILOBYTES],
            'form.remove_image' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function imageMessages(): array
    {
        return [
            'form.image.image' => 'The offer image must be a picture: upload a JPG, PNG or WebP image.',
            'form.image.mimes' => 'Upload the offer image as a JPG, PNG or WebP image.',
            'form.image.max' => 'The offer image must be 2 MB or smaller.',
            'form.image.uploaded' => 'The offer image could not be uploaded. Try a JPG, PNG or WebP up to 2 MB.',
        ];
    }

    protected function saveImage(int $sellerId, Coupon $coupon): void
    {
        app(SaveCouponImageAction::class)->handle(
            $sellerId,
            $coupon,
            $this->pickedImage(),
            (bool) ($this->form['remove_image'] ?? false),
        );
    }
}
