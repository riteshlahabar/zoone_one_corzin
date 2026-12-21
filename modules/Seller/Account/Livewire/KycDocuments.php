<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Actions\Seller\DeleteSellerDocumentAction;
use App\Actions\Seller\StoreSellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Exceptions\PictureRefusedException;
use App\Livewire\Concerns\WithGuardedUploads;
use App\Models\SellerAccount;
use App\Pictures\DocumentStore;
use App\Pictures\PicturePurpose;
use App\Repositories\Contracts\SellerDocumentRepositoryContract;
use App\Rules\DocumentSize;
use App\Rules\ProcessablePicture;
use App\Support\KycRequirement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Account\KycChecklist;
use Modules\Seller\Shell\CurrentStore;
use RuntimeException;

/**
 * Account → KYC: one "KYC documents" list, one row per paper: Add when
 * it is missing, View, Edit and Delete at any status once it is there. Add and
 * Edit open a small modal for that row's file. Bank details (BankDetailsForm)
 * sit below the list.
 *
 * Reachable at every seller status — a pending store is sent here, because
 * these uploads are what a review waits on — so it is outside `seller.approved`.
 *
 * The screen collects a type and a file and hands both to
 * StoreSellerDocumentAction, which owns the disk, the path and replacement;
 * mime and size are declared here only so the seller gets a message against
 * the input, and the Action re-checks them.
 *
 * Add and Edit carry a type, never an id. Delete carries an id, looked up
 * among this account's own papers, so another seller's id finds nothing.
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
        $account = $this->account();
        $type = $this->askedType((string) $this->uploadType);
        $current = $type === null ? null : $this->documents()->currentKyc((int) $account->id, $type);

        return view('seller-account::kyc', [
            'rows' => app(KycChecklist::class)->for($account),
            'requirements' => app(KycChecklist::class)->requiredStates($account),
            'account' => $account,
            'kyc' => app(KycRequirement::class),
            'uploadingType' => $type,
            'editing' => $current,
        ])->layoutData([
            'pageTitle' => 'KYC documents',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'KYC documents']],
        ]);
    }

    /** Opens the Add / Edit modal for one row, whatever the paper's status. */
    public function openUpload(string $type): void
    {
        $this->resetValidation();
        $this->reset(['upload', 'failedUploads']);

        $this->uploadType = $this->askedType($type)?->value;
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
            app(StoreSellerDocumentAction::class)->handle($this->account(), $type, $this->upload, Auth::user());
        } catch (PictureRefusedException $e) {
            // Shown under the file field, with the dialog still open.
            throw $e;
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
            $this->reloadScreen();

            return;
        }

        session()->flash('success', "{$type->label()} saved and awaiting check. ZooneOne will check it shortly.");

        $this->reloadScreen();
    }

    /** The CRUD kit's row-action contract, so the shared confirm modal drives it. */
    public function rowAction(string $key, int $id): void
    {
        if ($key !== 'delete') {
            return;
        }

        $account = $this->account();
        $type = $this->documents()->findKyc((int) $account->id, $id)?->type;

        if ($type !== null && app(DeleteSellerDocumentAction::class)->handle($account, $type, Auth::user())) {
            session()->flash('success', "{$type->label()} deleted.".($type->isRequired() ? ' It is a required document: add it again.' : ''));
        } else {
            session()->flash('error', 'That document is not on your account.');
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

    protected function uploadLimits(): array
    {
        return ['upload' => StoreSellerDocumentAction::MAX_KILOBYTES];
    }

    protected function uploadLimitText(int $kilobytes): string
    {
        return DocumentStore::LIMIT_TEXT;
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'uploadType' => ['required', 'string', 'in:'.implode(',', array_column(SellerDocumentType::asked(), 'value'))],
            'upload' => [
                'required',
                'file',
                'mimes:'.implode(',', StoreSellerDocumentAction::MIMES),
                new DocumentSize,
                new ProcessablePicture(PicturePurpose::Document),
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
        ];
    }

    /** The type, or null when it is unknown or ZooneOne does not ask for it. */
    private function askedType(string $type): ?SellerDocumentType
    {
        $known = SellerDocumentType::tryFrom($type);

        return $known === null || $known->isRetired() ? null : $known;
    }

    private function documents(): SellerDocumentRepositoryContract
    {
        return app(SellerDocumentRepositoryContract::class);
    }

    /** Always the signed-in seller's own account, never one named in a URL. KYC is common to all stores. */
    private function account(): SellerAccount
    {
        $account = app(CurrentStore::class)->account();
        abort_if($account === null, 404);

        return $account;
    }
}
