<?php

declare(strict_types=1);

namespace App\Actions\Trader;

use App\Actions\Trader\Data\TraderProductData;
use App\Exceptions\PictureRefusedException;
use App\Exceptions\TraderRefusedException;
use App\Models\TraderProduct;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Trader\TraderOwner;
use App\Trader\TraderPhoto;
use App\Trader\TraderProductRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Adds or edits one product of a trader. The photo is reduced and stored by
 * PictureStore; a replaced or removed file is deleted once the save is final.
 */
final class SaveTraderProductAction
{
    public function __construct(
        private readonly TraderProductRepositoryContract $products,
        private readonly PictureStore $pictures,
    ) {}

    /**
     * @param  ?int  $productId  null adds one
     * @param  bool  $removePhoto  ignored when a new photo is given
     *
     * @throws TraderRefusedException on `product` (not this owner's), `name` or `price_from`
     * @throws PictureRefusedException a photo that cannot be used
     */
    public function handle(TraderOwner $owner, TraderProductData $data, ?int $productId = null, ?UploadedFile $photo = null, bool $removePhoto = false): TraderProduct
    {
        $product = $productId === null
            ? new TraderProduct($owner->columns())
            : $this->products->find($productId, $owner) ?? throw new TraderRefusedException('This product no longer exists.', 'product');

        $this->assertFits($owner, $data, $product);
        $old = $product->photo_path;

        if ($photo !== null) {
            $path = $this->pictures->store($photo, PicturePurpose::ItemPhoto, TraderPhoto::DISK, TraderPhoto::folder($owner));
            // A caller saving several things at once may still undo this one.
            DB::afterRollBack(fn () => TraderPhoto::delete([$path], $owner));
            $product->photo_path = $path;
        } elseif ($removePhoto) {
            $product->photo_path = null;
        }

        $product->fill([
            'name' => $data->name,
            'size_variety' => $data->sizeVariety,
            'grade' => $data->grade,
            'price_from_paise' => $data->priceFromPaise,
            'price_to_paise' => $data->priceToPaise,
            'price_unit' => $data->priceUnit,
            'stock' => $data->stock,
            'is_active' => $data->isActive ?? $product->is_active,
        ])->save();

        if ($old !== null && $old !== $product->photo_path) {
            DB::afterCommit(fn () => TraderPhoto::delete([$old], $owner));
        }

        return $product;
    }

    private function assertFits(TraderOwner $owner, TraderProductData $data, TraderProduct $product): void
    {
        $from = $data->priceFromPaise;

        if ($from !== null && ($from < TraderProductRules::MIN_PRICE_PAISE || $data->priceUnit === null || ($data->priceToPaise ?? $from) < $from)) {
            throw new TraderRefusedException('Check the price: from, to and the unit.', 'price_from');
        }

        $same = $this->products->findSame($owner, $data->name, $data->sizeVariety, $data->grade);

        if ($same !== null && ! $same->is($product)) {
            throw new TraderRefusedException("\"{$same->name}\" is already added with this size or variety and grade.", 'name');
        }
    }
}
