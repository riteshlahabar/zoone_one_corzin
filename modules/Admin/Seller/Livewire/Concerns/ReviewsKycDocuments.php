<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire\Concerns;

use App\Actions\Seller\RejectSellerDocumentAction;
use App\Actions\Seller\VerifySellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use App\Support\KycRequirement;

/**
 * Open, verify, unverify or reject one KYC paper from the seller review screen.
 * Every lookup is scoped to the seller under review, so a document id from
 * another store is "not on this seller", never a change.
 *
 * Expects the using component to have `int $sellerId`.
 */
trait ReviewsKycDocuments
{
    /** The document whose reject-reason box is open. */
    public ?int $rejectingDocumentId = null;

    public string $documentReason = '';

    /** The document shown in the viewer modal. */
    public ?int $viewingDocumentId = null;

    public function openDocument(int $documentId): void
    {
        $this->cancelRejectDocument();
        $this->viewingDocumentId = $this->documentOfThisSeller($documentId)?->id;
    }

    public function closeDocument(): void
    {
        $this->viewingDocumentId = null;
        $this->cancelRejectDocument();
    }

    public function verifyDocument(int $documentId): void
    {
        $document = $this->documentOfThisSeller($documentId);

        if ($document !== null && ! $document->isVerified()) {
            app(VerifySellerDocumentAction::class)->handle($document, true, auth()->user());
        }
    }

    public function toggleDocument(int $documentId): void
    {
        $document = $this->documentOfThisSeller($documentId);

        if ($document !== null) {
            app(VerifySellerDocumentAction::class)->handle($document, ! $document->isVerified(), auth()->user());
        }
    }

    public function askRejectDocument(int $documentId): void
    {
        $this->resetValidation('documentReason');
        $this->documentReason = '';
        $this->rejectingDocumentId = $this->documentOfThisSeller($documentId)?->id;
    }

    public function cancelRejectDocument(): void
    {
        $this->resetValidation('documentReason');
        $this->reset(['rejectingDocumentId', 'documentReason']);
    }

    public function rejectDocument(): void
    {
        $this->validate(
            ['documentReason' => ['required', 'string', 'min:5', 'max:255']],
            [
                'documentReason.required' => 'Tell the seller why this document is rejected.',
                'documentReason.min' => 'Give at least 5 characters, so the seller knows what to fix.',
                'documentReason.max' => 'Keep the reason under 255 characters.',
            ],
        );

        $document = $this->documentOfThisSeller((int) $this->rejectingDocumentId);

        if ($document !== null) {
            app(RejectSellerDocumentAction::class)->handle($document, $this->documentReason, auth()->user());
        }

        $this->cancelRejectDocument();
    }

    /**
     * One card per document type, in enum order, holding the latest upload of
     * that type, or null when the seller has not uploaded it. `required`
     * follows KycRequirement, so a grandfathered store's back sides are not.
     *
     * @return list<array{type: SellerDocumentType, document: ?SellerDocument, required: bool}>
     */
    /** The seller account whose KYC this screen reviews (a store's account, or the account itself). */
    abstract protected function kycAccountId(): int;

    private function kycCards(Seller|SellerAccount $seller): array
    {
        $latest = $seller->documents
            ->sortBy('created_at')
            ->keyBy(fn (SellerDocument $document) => $document->type->value);
        $required = app(KycRequirement::class)->requiredFor($seller);

        return array_map(
            fn (SellerDocumentType $type) => [
                'type' => $type,
                'document' => $latest->get($type->value),
                'required' => in_array($type, $required, true),
            ],
            SellerDocumentType::cases(),
        );
    }

    private function documentOfThisSeller(int $documentId): ?SellerDocument
    {
        $document = SellerDocument::query()
            ->where('seller_account_id', $this->kycAccountId())
            ->find($documentId);

        if ($document === null) {
            session()->flash('error', 'That document is not on this seller.');
        }

        return $document;
    }
}
