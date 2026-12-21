<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\Catalog\Approval\ApproveProductAction;
use App\Actions\Catalog\PublishOwnItemAction;
use App\Enums\UserRole;
use App\Models\Item;
use App\Models\User;
use App\Support\Approval\ReviewVersion;

/**
 * Takes a product the two steps to customers: its seller sends it, and an
 * admin approves what the review page shows. Needs an admin in the fixture.
 */
trait ApprovesProducts
{
    /** A new product, or the change waiting on a live one. */
    private function approveProduct(Item $item): Item
    {
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        app(PublishOwnItemAction::class)->handle($item->refresh(), $admin);

        return app(ApproveProductAction::class)->handle(
            (int) $item->id,
            app(ReviewVersion::class)->of($item->refresh()),
            $admin,
        );
    }
}
