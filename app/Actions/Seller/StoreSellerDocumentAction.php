<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerDocumentType;
use App\Enums\SellerEvent;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use App\Models\User;
use App\Pictures\DocumentStore;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\SellerDocumentRepositoryContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * A seller adding one KYC paper, or editing the one it has.
 *
 * Four rules live here rather than on the screen, so the API and any future
 * importer get them for nothing:
 *
 *  1. **The file is never trusted.** It is written under a generated name on
 *     the private disk — `storage/app/private`, outside the webroot — so the
 *     client filename cannot pick the path, the extension or the collision.
 *     The name the seller sees is kept as data in `original_name`.
 *  2. **One live paper per type.** An edit replaces the paper it supersedes,
 *     file and row together, whatever its status.
 *  3. **An edited paper is unchecked.** It is a new row, never an update, so it
 *     starts with no verification and no rejection — and an admin still
 *     looking at the old one cannot verify a file they have not seen.
 *  4. **Only a paper ZooneOne asks for.** A retired type is refused before
 *     the file is written.
 *
 * Mime and size are validated by the screen, so the seller gets a message
 * against the input, and checked again by DocumentStore, which keeps a PDF as
 * sent and reduces a photo.
 *
 * @see docs/rules/security.md
 */
final class StoreSellerDocumentAction
{
    /** Accepted types. One list, shared by the screen's rules and this guard. */
    public const MIMES = DocumentStore::MIMES;

    /** The largest file of any type; a PDF has its own lower limit (DocumentStore). */
    public const MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    public function __construct(
        private readonly SellerDocumentRepositoryContract $documents,
        private readonly RecordSellerEventAction $history,
        private readonly DocumentStore $files,
    ) {}

    /** @throws RuntimeException when ZooneOne no longer asks for this paper */
    public function handle(SellerAccount $account, SellerDocumentType $type, UploadedFile $file, User $by): SellerDocument
    {
        if ($type->isRetired()) {
            throw new RuntimeException('That is not a document type ZooneOne asks for.');
        }

        $stored = $this->files->store(
            $file,
            "seller-documents/account-{$account->id}",
            $type === SellerDocumentType::ShopPhoto ? PicturePurpose::ShopPhoto : PicturePurpose::Document,
        );

        try {
            [$document, $replaced] = DB::transaction(
                fn (): array => $this->swap((int) $account->id, $type, $stored, $by),
            );
        } catch (Throwable $e) {
            Storage::disk('local')->delete(SmallCopy::with($stored['path'], 'local'));

            throw $e;
        }

        // Only after the commit: a rolled-back edit must still have its old file.
        Storage::disk('local')->delete(SmallCopy::with($replaced->pluck('path'), 'local'));

        return $document;
    }

    /**
     * @param  array{original_name: string, path: string, mime: string, size_bytes: int}  $stored
     * @return array{0: SellerDocument, 1: Collection<int, SellerDocument>} the new paper and those it replaced
     */
    private function swap(int $accountId, SellerDocumentType $type, array $stored, User $by): array
    {
        $replaced = $this->documents->lockKyc($accountId, $type);

        $document = SellerDocument::query()->create([
            'seller_account_id' => $accountId,
            'type' => $type->value,
            ...$stored,
        ]);

        $replaced->each(fn (SellerDocument $paper) => $paper->delete());

        $this->record($document, $replaced->first(), $by);

        return [$document, $replaced];
    }

    private function record(SellerDocument $document, ?SellerDocument $before, User $by): void
    {
        $this->history->forAccount(
            accountId: (int) $document->seller_account_id,
            event: $before === null ? SellerEvent::KycDocumentUploaded : SellerEvent::KycDocumentReplaced,
            by: $by,
            meta: $before === null
                ? ['document' => $document->type->label(), 'file' => $document->original_name]
                : [
                    'document' => $document->type->label(),
                    'file' => ['old' => $before->original_name, 'new' => $document->original_name],
                    'document_status' => ['old' => $before->statusLabel(), 'new' => $document->statusLabel()],
                ],
        );
    }
}
