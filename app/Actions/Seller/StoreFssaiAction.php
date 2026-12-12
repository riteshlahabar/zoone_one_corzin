<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\BusinessType;
use App\Enums\SellerDocumentType;
use App\Enums\SellerEvent;
use App\Models\Seller;
use App\Models\SellerDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Requirements 5.6–5.9: a food store may submit its FSSAI licence (optional);
 * admin verifies or rejects it. It is never a publishing condition, and the
 * legal licensing duty stays with the seller.
 */
final class StoreFssaiAction
{
    public function submit(Seller $store, ?string $number, ?UploadedFile $file): Seller
    {
        if ($store->businessType() !== BusinessType::Food) {
            throw new InvalidArgumentException('FSSAI details are for food stores only.');
        }

        $number = trim((string) $number);

        if ($number !== '' && preg_match('/^[0-9]{14}$/', $number) !== 1) {
            throw new InvalidArgumentException('An FSSAI licence number is 14 digits.');
        }

        if ($number === '' && $file === null) {
            throw new InvalidArgumentException('Enter the FSSAI number or upload the licence.');
        }

        $path = null;

        if ($file !== null) {
            if (! in_array(strtolower((string) $file->guessExtension()), StoreSellerDocumentAction::MIMES, true)) {
                throw new RuntimeException('Upload a PDF, JPG or PNG file.');
            }

            if ($file->getSize() > StoreSellerDocumentAction::MAX_KILOBYTES * 1024) {
                throw new RuntimeException('The file is too large. Upload one under 4 MB.');
            }

            $path = $file->store("seller-documents/store-{$store->id}", 'local');

            if ($path === false) {
                throw new RuntimeException('The document could not be stored. Please try again.');
            }
        }

        DB::transaction(function () use ($store, $number, $file, $path): void {
            if ($number !== '') {
                $store->forceFill(['fssai' => $number])->save();
            }

            if ($path !== null) {
                SellerDocument::query()->create([
                    'seller_account_id' => $store->seller_account_id,
                    'seller_id' => $store->id,
                    'type' => SellerDocumentType::FssaiLicence->value,
                    'original_name' => mb_substr(basename((string) $file->getClientOriginalName()), 0, 255),
                    'path' => $path,
                    'mime' => mb_substr((string) $file->getMimeType(), 0, 100),
                    'size_bytes' => (int) $file->getSize(),
                ]);
            }
        });

        return $store->refresh();
    }

    public function verify(SellerDocument $document, User $admin): SellerDocument
    {
        $this->assertFssai($document);
        $document->forceFill(['verified_at' => now(), 'rejected_at' => null, 'rejection_reason' => null])->save();
        app(RecordSellerEventAction::class)->handle((int) $document->seller_id, SellerEvent::FssaiVerified, $admin);

        return $document;
    }

    public function reject(SellerDocument $document, string $reason, User $admin): SellerDocument
    {
        $this->assertFssai($document);
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('Enter the reason the FSSAI document was rejected.');
        }

        $document->forceFill(['verified_at' => null, 'rejected_at' => now(), 'rejection_reason' => mb_substr($reason, 0, 500)])->save();
        app(RecordSellerEventAction::class)->handle((int) $document->seller_id, SellerEvent::FssaiRejected, $admin, $reason);

        return $document;
    }

    private function assertFssai(SellerDocument $document): void
    {
        if ($document->seller_id === null || $document->type !== SellerDocumentType::FssaiLicence) {
            throw new InvalidArgumentException('That is not a store FSSAI document.');
        }
    }
}
