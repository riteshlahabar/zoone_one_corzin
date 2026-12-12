<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerDocumentType;
use App\Exceptions\DocumentLockedException;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A seller uploading one KYC paper.
 *
 * Three rules live here rather than on the screen, so the API and any future
 * importer get them for nothing:
 *
 *  1. **The file is never trusted.** It is written under a generated name on
 *     the private disk — `storage/app/private`, outside the webroot — so the
 *     client filename cannot pick the path, the extension or the collision.
 *     The name the seller sees is kept as data in `original_name`.
 *  2. **One live paper per type.** A re-upload replaces the unverified one it
 *     supersedes, file and row together, so the admin viewer never shows two
 *     PAN cards and has to guess which is current.
 *  3. **A verified paper is locked.** See DocumentLockedException.
 *
 * Mime and size are validated by the caller — the screen declares them per
 * field so the seller gets a message against the input — and re-checked here
 * against the same list, because a rule enforced only in a form is a rule the
 * next caller forgets.
 *
 * @see docs/rules/security.md
 */
final class StoreSellerDocumentAction
{
    /** Accepted types. One list, shared by the screen's rules and this guard. */
    public const MIMES = ['pdf', 'jpg', 'jpeg', 'png'];

    public const MAX_KILOBYTES = 4096;

    /** @param  Seller|SellerAccount  $seller  KYC is the seller account's; a store stands for its account. */
    public function handle(Seller|SellerAccount $seller, SellerDocumentType $type, UploadedFile $file): SellerDocument
    {
        $accountId = $seller instanceof SellerAccount ? (int) $seller->id : (int) $seller->seller_account_id;
        $existing = $this->existing($accountId, $type);

        if ($existing?->isVerified() === true) {
            throw DocumentLockedException::verified($type);
        }

        $this->guardFile($file);

        $path = $file->store("seller-documents/account-{$accountId}", 'local');

        if ($path === false) {
            throw new RuntimeException('The document could not be stored. Please try again.');
        }

        return DB::transaction(function () use ($accountId, $type, $file, $path, $existing): SellerDocument {
            $document = SellerDocument::query()->create([
                'seller_account_id' => $accountId,
                'type' => $type->value,
                // Kept for display only, and basename-ed so a crafted name
                // like "../../x" cannot read as a path anywhere downstream.
                'original_name' => mb_substr(basename((string) $file->getClientOriginalName()), 0, 255),
                'path' => $path,
                'mime' => mb_substr((string) $file->getMimeType(), 0, 100),
                'size_bytes' => (int) $file->getSize(),
            ]);

            if ($existing !== null) {
                $this->discard($existing);
            }

            return $document;
        });
    }

    /** The paper this type currently holds, if any. */
    private function existing(int $accountId, SellerDocumentType $type): ?SellerDocument
    {
        return SellerDocument::query()
            ->where('seller_account_id', $accountId)
            ->where('type', $type->value)
            ->latest('id')
            ->first();
    }

    /**
     * Mime and size, checked against the real file rather than the headers the
     * browser sent, so a .php renamed to .pdf is refused here too.
     */
    private function guardFile(UploadedFile $file): void
    {
        $extension = strtolower((string) $file->guessExtension());

        if (! in_array($extension, self::MIMES, true)) {
            throw new RuntimeException('Upload a PDF, JPG or PNG file.');
        }

        if ($file->getSize() > self::MAX_KILOBYTES * 1024) {
            throw new RuntimeException('That file is larger than 4 MB.');
        }
    }

    /** Row and file go together: an orphan file on a shared host is never cleaned up. */
    private function discard(SellerDocument $document): void
    {
        Storage::disk('local')->delete($document->path);

        $document->delete();
    }
}
