<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\SaveItemPhotosAction;
use App\Models\Item;
use Livewire\Attributes\Locked;

/**
 * Several photos for each variation row of the Add item screen; the first is
 * the variation's cover. The files are checked and held by HandlesItemPhotos;
 * a row keeps only its own tokens.
 *
 * A row is known by its key, never by its number: removing a row moves the
 * numbers, and a file still uploading for a row that is gone is dropped.
 */
trait CollectsNewVariantPhotos
{
    /** @var array<string, array<int, mixed>> row key => its file input; emptied into the row */
    public array $variationPhotos = [];

    #[Locked]
    public int $variantKeyCounter = 0;

    public function updatedVariationPhotos(mixed $files, ?string $key = null): void
    {
        $this->variationPhotos = array_fill_keys(array_column($this->newVariants, 'key'), []);
        $index = $this->variantRowIndex($key);

        if ($index === null) {
            return;
        }

        $this->newVariants[$index]['photos'] = $this->takePhotos(
            is_array($files) ? $files : [$files], $this->newVariants[$index]['photos'], 'variationPhotos.'.$key,
        );
    }

    public function removeVariationPhoto(string $key, string $token): void
    {
        $index = $this->variantRowIndex($key);

        if ($index !== null && in_array($token, $this->newVariants[$index]['photos'], true)) {
            $this->newVariants[$index]['photos'] = array_values(array_diff($this->newVariants[$index]['photos'], [$token]));
            unset($this->newPhotos[$token]);
            $this->resetValidation(['newPhotos.'.$token, "newVariants.{$index}.photos"]);
        }
    }

    public function makeVariationCover(string $key, string $token): void
    {
        $index = $this->variantRowIndex($key);

        if ($index !== null && in_array($token, $this->newVariants[$index]['photos'], true)) {
            $this->newVariants[$index]['photos'] = [$token, ...array_values(array_diff($this->newVariants[$index]['photos'], [$token]))];
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<array{token: string, url: ?string, name: string}> for the view
     */
    public function variationPhotoTiles(array $row): array
    {
        return $this->tilesFor($row['photos'] ?? []);
    }

    private function nextVariantKey(): string
    {
        $key = 'r'.(++$this->variantKeyCounter);
        $this->variationPhotos[$key] = [];

        return $key;
    }

    private function variantRowIndex(?string $key): ?int
    {
        $index = $key === null ? false : array_search($key, array_column($this->newVariants, 'key'), true);

        return $index === false ? null : $index;
    }

    /** @param  array<string, mixed>  $row  a row being removed */
    private function forgetVariantPhotos(array $row): void
    {
        $this->newPhotos = array_diff_key($this->newPhotos, array_flip($row['photos'] ?? []));
        $this->forgetFailedUpload('variationPhotos.'.$row['key']);
        unset($this->variationPhotos[$row['key']]);
    }

    private function forgetFailedVariantPhotos(): void
    {
        foreach (array_keys($this->variationPhotos) as $key) {
            $this->forgetFailedUpload('variationPhotos.'.$key);
        }
    }

    /** These messages go by row key, so they stay right when rows move. */
    private function showFailedVariantPhotos(): void
    {
        foreach (array_keys($this->variationPhotos) as $key) {
            if (isset($this->failedUploads['variationPhotos.'.$key])) {
                $this->addError('variationPhotos.'.$key, $this->failedUploads['variationPhotos.'.$key]);
            }
        }
    }

    /** @return array<string, mixed> */
    private function variantPhotoRules(): array
    {
        return [
            'newVariants.*.photos' => ['array', 'max:'.SaveItemPhotosAction::MAX],
            'newVariants.*.photos.*' => ['string'],
        ];
    }

    /** @return array<string, string> */
    private function variantPhotoMessages(): array
    {
        return ['newVariants.*.photos.max' => 'A variation can have at most '.SaveItemPhotosAction::MAX.' photos.'];
    }

    /** @param  array<string, mixed>  $row */
    private function persistVariantPhotos(Item $variant, array $row): void
    {
        if (($row['photos'] ?? []) !== []) {
            $this->persistPhotos($variant, $row['photos']);
        }
    }
}
