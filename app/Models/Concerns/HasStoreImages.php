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

    /** The cover for a card: its small copy when there is one. */
    public function smallCoverUrl(): ?string
    {
        return StoreImagePath::smallUrl($this->cover_path, (int) $this->getKey())
            ?? StoreShopPhoto::url((int) $this->getKey());
    }
}
