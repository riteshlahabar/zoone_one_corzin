<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Actions\Seller\DeleteSellerDocumentAction;
use App\Actions\Seller\StoreSellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Models\SellerDocument;
use App\Models\Seller;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use Modules\Seller\Account\KycChecklist;
use Modules\Seller\Shell\CurrentStore;
use RuntimeException;

/**
 * Account → KYC: one "KYC documents" table, one row per paper, each with its
 * own Upload button that opens a small modal for that row's file. Bank
 * details (BankDetailsForm) sit below the table.
 *
 * Reachable at every seller status — a pending store is sent here, because
 * these uploads are what a review waits on — so it is outside `seller.approved`.
 *
 * The screen collects a type and a file and hands both to
 * StoreSellerDocumentAction, which owns the disk, the path, replacement and
 * the verified-paper lock; mime and size are declared here only so the seller
 * gets a message against the input, and the Action re-checks them.
 *
 * No document id in any write: a withdrawal is matched against this store's
 * own rows, so an id from another store is "not yours", not a delete.
 */
#[Layout('cuba.layouts.master')]
final class KycDocuments extends Component
{
    use WithFileUploads;

    /** The row whose upload modal is open, or null when it is closed. */
    public ?string $uploadType = null;

    /** The pending upload. Untyped: Livewire swaps a temporary file in here. */
    public $upload = null;

    public function render(): View
    {
        return view('seller-account::kyc', [
            'rows' => app(KycChecklist::class)->for($this->store()),
            'uploadingType' => SellerDocumentType::tryFrom((string) $this->uploadType),
            'maxKilobytes' => StoreSellerDocumentAction::MAX_KILOBYTES,
        ])->layoutData([
            'pageTitle' => 'KYC documents',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'KYC documents']],
        ]);
    }

    /** Opens the upload modal for one row. A locked (verified) row cannot be opened. */
    public function openUpload(string $type): void
    {
        $this->resetValidation();
        $this->reset(['upload']);

        $documentType = SellerDocumentType::tryFrom($type);

        if ($documentType === null) {
            $this->uploadType = null;

            return;
        }

        if ($this->currentDocument($documentType)?->isVerified() === true) {
            session()->flash('error', "Your {$documentType->label()} is verified and locked. Contact support if it is wrong.");
            $this->uploadType = null;
            $this->reloadScreen();

            return;
        }

        $this->uploadType = $documentType->value;
    }

    public function closeUpload(): void
    {
        $this->resetValidation();
        $this->reset(['uploadType', 'upload']);
    }

    public function save(): void
    {
        try {
            $this->validate($this->rules(), $this->messages(), ['uploadType' => 'document', 'upload' => 'file']);
        } catch (ValidationException $e) {
            // Livewire fills its error bag only after this method unwinds, so it
            // is set here or the scroll-to-first-invalid script has nothing to read.
            $this->setErrorBag($e->validator->errors());
            $this->dispatch('crud-focus-invalid', field: $e->validator->errors()->has('uploadType') ? 'uploadType' : 'upload');

            throw $e;
        }

        $type = SellerDocumentType::from((string) $this->uploadType);

        try {
            app(StoreSellerDocumentAction::class)->handle($this->store(), $type, $this->upload);
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
            $this->reloadScreen();

            return;
        }

        session()->flash('success', "{$type->label()} uploaded. ZooneOne will check it shortly.");

        $this->reloadScreen();
    }

    /** Mirrors the kit's row-action contract, so the shared confirm modal drives it. */
    public function rowAction(string $key, int $id): void
    {
        if ($key !== 'withdraw') {
            return;
        }

        $document = $this->ownDocument($id);

        if ($document === null) {
            session()->flash('error', 'That document is not on your store.');
            $this->reloadScreen();

            return;
        }

        try {
            app(DeleteSellerDocumentAction::class)->handle($document);
            session()->flash('success', 'Document withdrawn. Upload the replacement when you are ready.');
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->reloadScreen();
    }

    /**
     * The flash banner belongs to the layout, which a Livewire update does not
     * redraw, so the screen reloads over wire:navigate to show the outcome.
     */
    private function reloadScreen(): void
    {
        $this->redirectRoute('seller.kyc', navigate: true);
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'uploadType' => ['required', 'string', 'in:'.implode(',', SellerDocumentType::values())],
            'upload' => [
                'required',
                'file',
                'mimes:'.implode(',', StoreSellerDocumentAction::MIMES),
                'max:'.StoreSellerDocumentAction::MAX_KILOBYTES,
            ],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'uploadType.required' => 'Choose which document you are uploading.',
            'uploadType.in' => 'That is not a document type ZooneOne asks for.',
            'upload.required' => 'Choose a file to upload.',
            'upload.file' => 'Choose a file to upload.',
            'upload.mimes' => 'Upload a PDF, JPG or PNG. Scans and phone photos are both fine.',
            'upload.max' => 'That file is larger than 4 MB. Compress it or photograph it again.',
        ];
    }

    private function currentDocument(SellerDocumentType $type): ?SellerDocument
    {
        return SellerDocument::query()
            ->where('seller_id', $this->store()->getKey())
            ->where('type', $type->value)
            ->latest('id')
            ->first();
    }

    /** Scoped to this store, so another store's document id is simply absent. */
    private function ownDocument(int $id): ?SellerDocument
    {
        return SellerDocument::query()
            ->where('seller_id', $this->store()->getKey())
            ->find($id);
    }

    /** Always the signed-in account's own store, never one named in a URL. */
    private function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }
}
