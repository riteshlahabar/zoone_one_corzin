<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\BusinessType;
use App\Enums\SellerDocumentType;
use App\Enums\SellerEvent;
use App\Models\Seller;
use App\Models\SellerDocument;
use App\Models\User;
use App\Pictures\DocumentStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Requirements 5.6–5.9: a food store may submit its FSSAI licence (optional);
 * admin verifies or rejects it. It is never a publishing condition, and the
 * legal licensing duty stays with the seller.
 */
final class StoreFssaiAction
{
    public function __construct(private readonly DocumentStore $documents) {}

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

        $stored = $file === null ? null : $this->documents->store($file, "seller-documents/store-{$store->id}");

        DB::transaction(function () use ($store, $number, $stored): void {
            if ($number !== '') {
                $store->forceFill(['fssai' => $number])->save();
            }

            if ($stored !== null) {
                SellerDocument::query()->create([
                    'seller_account_id' => $store->seller_account_id,
                    'seller_id' => $store->id,
                    'type' => SellerDocumentType::FssaiLicence->value,
                    ...$stored,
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
