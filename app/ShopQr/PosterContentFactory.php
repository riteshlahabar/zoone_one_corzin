<?php

declare(strict_types=1);

namespace App\ShopQr;

use App\Models\Seller;
use App\Support\BusinessName;

/** Gathers one store's poster content from its link and the marketplace's name. */
final class PosterContentFactory
{
    public function __construct(private readonly ShopLink $link) {}

    public function for(Seller $store): PosterContent
    {
        return new PosterContent(
            marketplace: BusinessName::current(),
            storeName: trim((string) $store->store_name),
            linkUrl: $this->link->url($store),
            linkLabel: $this->link->label($store),
        );
    }
}
