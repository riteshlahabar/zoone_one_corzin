<?php

declare(strict_types=1);

namespace Modules\Seller\Http\Controllers;

use App\Repositories\Contracts\RefundRequestRepositoryContract;
use Illuminate\Support\Facades\Storage;
use Modules\Seller\Shell\CurrentStore;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A refund request's photo. Only this store's requests: another store's id is a 404. */
final class RefundPhotoController
{
    public function __invoke(int $id, RefundRequestRepositoryContract $requests, CurrentStore $store): StreamedResponse
    {
        $request = $requests->findForSeller($id, (int) $store->orFail()->id);

        abort_if($request === null || $request->photo_path === null, 404);
        abort_unless(Storage::disk('local')->exists($request->photo_path), 404);

        return Storage::disk('local')->response($request->photo_path, 'refund-'.$request->id.'.'.pathinfo($request->photo_path, PATHINFO_EXTENSION));
    }
}
