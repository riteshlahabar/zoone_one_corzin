<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Http\Controllers;

use App\Models\SellerDocument;
use Illuminate\Support\Facades\Storage;
use Modules\Seller\Shell\CurrentStore;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Hands a seller back a paper it uploaded itself.
 *
 * The route carries a document id and nothing else: the store comes from
 * CurrentStore, off the session, and the lookup is scoped to it. Another
 * store's id is therefore a 404 rather than a leak — the same shape as the
 * admin viewer's controller, scoped to the signed-in shop instead of to a
 * seller named in the URL.
 *
 * Files live on the private disk, outside the webroot, so this controller is
 * the only way to read one and the authorization cannot be walked around with
 * a guessed /storage URL.
 */
final class KycDocumentController
{
    public function __invoke(int $document): StreamedResponse
    {
        $account = app(CurrentStore::class)->account();
        abort_if($account === null, 404);

        $record = SellerDocument::query()
            ->where('seller_account_id', $account->id)
            ->findOrFail($document);

        abort_unless(Storage::disk('local')->exists($record->path), 404);

        return Storage::disk('local')->response($record->path, $record->original_name);
    }
}
