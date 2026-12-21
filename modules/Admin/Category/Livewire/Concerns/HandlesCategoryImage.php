<?php

declare(strict_types=1);

namespace Modules\Admin\Category\Livewire\Concerns;

use App\Actions\Catalog\SaveCategoryImageAction;
use App\Livewire\Concerns\SavesPicturesWithRecord;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Models\Category;
use App\Pictures\PicturePurpose;
use App\Rules\ProcessablePicture;
use App\Support\CategoryImageUrl;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The Image field of a marketplace category: upload, preview, replace and
 * remove. A subcategory has no image: its form shows no field, an upload is
 * refused and a stored path is left alone. The file binds to its own `$image` property
 * (not `$form`), so its error key is `image`. Validated by extension, real
 * mime type and size; the Action does the storing and the old-file delete.
 */
trait HandlesCategoryImage
{
    use SavesPicturesWithRecord, WithGuardedUploads {
        _startUpload as private livewireStartUpload;
    }

    public ?TemporaryUploadedFile $image = null;

    /** Ticked by the Remove button: the saved image is deleted on save. */
    public bool $removeImage = false;

    /** The stored path, read from the row on mount — never from the browser. */
    #[Locked]
    public ?string $currentImage = null;

    /** False for a subcategory. */
    abstract protected function takesImage(): bool;

    /** No upload address is handed out when the form has no image field. */
    #[Renderless]
    public function _startUpload($name, $fileInfo, $isMultiple): void
    {
        abort_unless($this->takesImage(), 403);

        $this->livewireStartUpload($name, $fileInfo, $isMultiple);
    }

    public function updatingImage(): void
    {
        abort_unless($this->takesImage(), 403);
    }

    public function updatedImage(): void
    {
        $this->removeImage = false;
        $this->validateOnly('image', $this->imageRules(), $this->imageMessages());
    }

    /** URL of the saved image for the preview, or null. */
    public function currentImageUrl(): ?string
    {
        return CategoryImageUrl::for($this->currentImage);
    }

    /** Preview of a just-picked file, only once it passed validation. */
    public function newImagePreviewUrl(): ?string
    {
        if ($this->image === null || $this->getErrorBag()->has('image') || ! $this->image->isPreviewable()) {
            return null;
        }

        return $this->image->temporaryUrl();
    }

    protected function uploadLimits(): array
    {
        return ['image' => SaveCategoryImageAction::MAX_KILOBYTES];
    }

    /** @return array<string, list<mixed>> */
    protected function imageRules(): array
    {
        return [
            'image' => [
                'bail',
                'nullable',
                'file',
                'mimes:'.implode(',', SaveCategoryImageAction::MIMES),
                'mimetypes:'.implode(',', SaveCategoryImageAction::MIME_TYPES),
                'max:'.SaveCategoryImageAction::MAX_KILOBYTES,
                // Reads the real pixels, so a renamed non-image fails here too.
                'dimensions:min_width=50,min_height=50',
                new ProcessablePicture(PicturePurpose::Category),
            ],
        ];
    }

    /** @return array<string, string> */
    protected function imageMessages(): array
    {
        return [
            'image.file' => 'The image did not upload. Please pick the file again.',
            'image.mimes' => 'Upload the image as a JPG, PNG or WebP file.',
            'image.mimetypes' => 'That file is not a real JPG, PNG or WebP image.',
            'image.max' => 'The image must be 10 MB or smaller.',
            'image.dimensions' => 'That file is not a readable image, or it is smaller than 50 × 50 px.',
            'image.uploaded' => 'The image did not upload. It must be 10 MB or smaller.',
        ];
    }

    protected function saveImage(Category $record): void
    {
        // A crafted "remove image" must not delete a subcategory's stored file.
        if (! $this->takesImage()) {
            return;
        }

        if ($this->image !== null) {
            app(SaveCategoryImageAction::class)->handle($record, $this->image);
        } elseif ($this->removeImage) {
            app(SaveCategoryImageAction::class)->remove($record);
        }
    }
}
