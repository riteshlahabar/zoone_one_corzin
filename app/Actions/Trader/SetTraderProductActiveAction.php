<?php

declare(strict_types=1);

namespace App\Actions\Trader;

use App\Exceptions\TraderRefusedException;
use App\Models\TraderProduct;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Trader\TraderOwner;

/** Shows a trader's product to customers, or hides it. */
final class SetTraderProductActiveAction
{
    public function __construct(private readonly TraderProductRepositoryContract $products) {}

    /** @throws TraderRefusedException on `product` (not this owner's) */
    public function handle(TraderOwner $owner, int $productId, bool $active): TraderProduct
    {
        $product = $this->products->find($productId, $owner) ?? throw new TraderRefusedException('This product no longer exists.', 'product');
        $product->update(['is_active' => $active]);

        return $product;
    }
}
