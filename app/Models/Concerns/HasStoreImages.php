<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\StoreImagePath;
use App\Support\StoreShopPhoto;

/** A store's logo and cover as web addresses: the full picture for its own page, the small copy for cards. */
trait HasStoreImages
{
    public function logoUrl(): ?string
    {
        return StoreImagePath::url($this->logo_path, (int) $this->getKey());
    }

    /** The logo for a list or card: its small copy when there is one. */
    public function smallLogoUrl(): ?string
    {
        return StoreImagePath::smallUrl($this->logo_path, (int) $this->getKey());
    }

    /** The Storefront cover, else the KYC shop photograph (placeholder when neither exists). */
    public function coverUrl(): ?string
    {
        return StoreImagePath::url($this->cover_path, (int) $this->getKey())
            ?? StoreShopPhoto::url((int) $this->getKey());
    }

    /** The cover or shop photograph for a card: its small copy when there is one. */
    public function smallCoverUrl(): ?string
    {
        return StoreImagePath::smallUrl($this->cover_path, (int) $this->getKey())
            ?? StoreShopPhoto::smallUrl((int) $this->getKey());
    }

    /**
     * `srcset` for the store's own page: an uploaded cover's two sizes. Null
     * without a copy, and for the shop photograph, which stays large there.
     */
    public function coverSrcset(): ?string
    {
        $full = StoreImagePath::url($this->cover_path, (int) $this->getKey());
        $small = StoreImagePath::smallUrl($this->cover_path, (int) $this->getKey());

        return $small === $full ? null : "{$small} 800w, {$full} 1920w";
    }
}
