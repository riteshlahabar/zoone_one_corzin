<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerDocumentType;
use App\Enums\SellerEvent;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use App\Models\User;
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
 * Three rules live here rather than on the screen, so the API and any future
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

    public function __construct(
        private readonly SellerDocumentRepositoryContract $documents,
        private readonly RecordSellerEventAction $history,
    ) {}

    public function handle(SellerAccount $account, SellerDocumentType $type, UploadedFile $file, User $by): SellerDocument
    {
        $this->guardFile($file);

        $path = $file->store("seller-documents/account-{$account->id}", 'local');

        if ($path === false) {
            throw new RuntimeException('The document could not be stored. Please try again.');
        }

        try {
            [$document, $replaced] = DB::transaction(
                fn (): array => $this->swap((int) $account->id, $type, $file, $path, $by),
            );
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);

            throw $e;
        }

        // Only after the commit: a rolled-back edit must still have its old file.
        Storage::disk('local')->delete($replaced->pluck('path')->all());

        return $document;
    }

    /** @return array{0: SellerDocument, 1: Collection<int, SellerDocument>} the new paper and those it replaced */
    private function swap(int $accountId, SellerDocumentType $type, UploadedFile $file, string $path, User $by): array
    {
        $replaced = $this->documents->lockKyc($accountId, $type);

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
}
