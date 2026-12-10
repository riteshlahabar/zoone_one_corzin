<?php

declare(strict_types=1);

namespace Modules\Admin\Refund\Http\Controllers;

use App\Repositories\Contracts\RefundRequestRepositoryContract;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a refund request's photo from the private disk. Behind EnsureAdmin,
 * which is the whole guard for the admin console.
 */
final class RefundPhotoController
{
    public function __invoke(int $id, RefundRequestRepositoryContract $requests): StreamedResponse
    {
        $request = $requests->findForAdmin($id);

        abort_if($request === null || $request->photo_path === null, 404);
        abort_unless(Storage::disk('local')->exists($request->photo_path), 404);

        return Storage::disk('local')->response($request->photo_path, 'refund-'.$request->id.'.'.pathinfo($request->photo_path, PATHINFO_EXTENSION));
    }
}
