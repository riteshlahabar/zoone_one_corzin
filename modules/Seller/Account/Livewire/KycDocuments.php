<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Actions\Seller\StoreSellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Models\SellerAccount;
use App\Models\SellerDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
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
 * No document id in any write, and no withdraw: once uploaded a paper is
 * locked to its row and can only be replaced (or is fully locked once verified).
 */
#[Layout('cuba.layouts.master')]
final class KycDocuments extends Component
{
    use WithGuardedUploads;

    /** The row whose upload modal is open, or null when it is closed. */
    public ?string $uploadType = null;

    /** The pending upload. Untyped: Livewire swaps a temporary file in here. */
    public $upload = null;

    public function render(): View
    {
        return view('seller-account::kyc', [
            'rows' => app(KycChecklist::class)->for($this->account()),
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
        $this->reset(['upload', 'failedUploads']);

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
        $this->reset(['uploadType', 'upload', 'failedUploads']);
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
            app(StoreSellerDocumentAction::class)->handle($this->account(), $type, $this->upload);
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
            $this->reloadScreen();

            return;
        }

        session()->flash('success', "{$type->label()} uploaded. ZooneOne will check it shortly.");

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

    protected function uploadLimits(): array
    {
        return ['upload' => StoreSellerDocumentAction::MAX_KILOBYTES];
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
            ->where('seller_account_id', $this->account()->id)
            ->where('type', $type->value)
            ->latest('id')
            ->first();
    }

    /** Always the signed-in seller's own account, never one named in a URL. KYC is common to all stores. */
    private function account(): SellerAccount
    {
        $account = app(CurrentStore::class)->account();
        abort_if($account === null, 404);

        return $account;
    }
}
