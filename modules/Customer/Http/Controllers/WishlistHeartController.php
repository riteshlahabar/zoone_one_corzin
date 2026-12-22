<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use App\Actions\Engagement\RemoveFromWishlistAction;
use App\Actions\Engagement\SaveToWishlistAction;
use App\Enums\ItemKind;
use App\Enums\UserRole;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Http\JsonResponse;
use Modules\Customer\Http\Requests\WishlistHeartRequest;
use Modules\Customer\Shell\SignIn\PendingWishlistSave;
use Modules\Customer\Shell\SignIn\ReturnAfterSignIn;

/**
 * `POST /wishlist/items/{id}` — the heart on every product card, one endpoint
 * for the whole storefront so no card mounts a component of its own.
 *
 * The route is in the `web` group (session + CSRF) and throttled. The saver
 * is always the signed-in customer, never a posted id, and a remove is scoped
 * to that customer by RemoveFromWishlistAction, so no other account's list is
 * reachable. A save re-loads the item through findForItemPage(), so a draft,
 * a withdrawn item or a suspended store's item is refused; services are not
 * products and are refused too. A guest is remembered and sent to sign in;
 * ContinueAfterSignIn saves the item and returns them to the same page.
 */
final class WishlistHeartController
{
    public function __invoke(
        WishlistHeartRequest $request,
        int $id,
        ItemRepositoryContract $items,
        SaveToWishlistAction $save,
        RemoveFromWishlistAction $remove,
    ): JsonResponse {
        $user = $request->user();

        if ($user === null) {
            app(ReturnAfterSignIn::class)->rememberThisPage(route('customer.home'));

            if ($request->wantsSaved()) {
                app(PendingWishlistSave::class)->remember($id);
            }

            return response()->json(['redirect' => route('customer.login')], 401);
        }

        // A seller or admin shares the session guard but has no wishlist.
        if ($user->role !== UserRole::Customer || ! $user->canSignIn()) {
            return response()->json(['message' => 'Only a customer account has a wishlist.'], 403);
        }

        if (! $request->wantsSaved()) {
            $remove->handle($user, $id);

            return response()->json(['saved' => false, 'message' => 'Removed from your wishlist.']);
        }

        $item = $items->findForItemPage($id);

        if ($item === null || $item->kind === ItemKind::Service) {
            return response()->json(['message' => 'That item is no longer available.'], 404);
        }

        $save->handle($user, $item);

        return response()->json(['saved' => true, 'message' => 'Saved to your wishlist.']);
    }
}
