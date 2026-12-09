<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Livewire;

use App\Actions\Seller\DeleteSellerDocumentAction;
use App\Actions\Seller\StoreSellerDocumentAction;
use App\Enums\SellerDocumentType;
use App\Models\Seller;
use App\Models\SellerDocument;
use App\Support\KycRequirement;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use Modules\Seller\Account\KycChecklist;
use Modules\Seller\Shell\CurrentStore;
use RuntimeException;

/**
 * The Account → KYC documents screen: one row per paper ZooneOne asks for,
 * with an upload box above it.
 *
 * Reachable at every seller status, and that is the point — a pending store is
 * sent here, because uploading these is the only thing standing between it and
 * a review. It is therefore outside the `seller.approved` gate.
 *
 * The screen collects a type and a file and hands both to
 * StoreSellerDocumentAction. It does not choose the disk, build the path or
 * decide what replaces what; mime and size are declared here only so the
 * seller gets a message against the input, and the Action re-checks them.
 *
 * There is no document id in any route: a withdrawal is matched against this
 * store's own rows, so an id from another store is "not yours", not a delete.
 */
#[Layout('cuba.layouts.master')]
final class KycDocuments extends Component
{
    use WithFileUploads;

    public string $type = '';

    /** The pending upload. Untyped: Livewire swaps a temporary file in here. */
    public $upload = null;

    public function render(): View
    {
        $store = $this->store();
        $checklist = app(KycChecklist::class);

        return view('seller-account::kyc', [
            'rows' => $checklist->for($store),
            'missing' => $checklist->missingRequired($store),
            'requirements' => $checklist->requiredStates($store),
            'canTrade' => app(KycRequirement::class)->allowsTrading($store),
            'typeOptions' => $this->selectableTypes($store),
            'maxKilobytes' => StoreSellerDocumentAction::MAX_KILOBYTES,
        ])->layoutData([
            'pageTitle' => 'KYC documents',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'KYC documents']],
        ]);
    }

    public function save(): void
    {
        try {
            $this->validate($this->rules(), $this->messages(), [
                'type' => 'document type',
                'upload' => 'file',
            ]);
        } catch (ValidationException $e) {
            // Same reason as ResourceForm::submit(): Livewire fills its error bag
            // only after this method unwinds, so it is set here or the
            // scroll-to-first-invalid rule has nothing to read.
            $this->setErrorBag($e->validator->errors());
            $this->focusFirstInvalid();

            throw $e;
        }

        try {
            app(StoreSellerDocumentAction::class)->handle(
                $this->store(),
                SellerDocumentType::from($this->type),
                $this->upload,
            );
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
            $this->reset(['upload']);

            return;
        }

        session()->flash('success', 'Document uploaded. ZooneOne will check it shortly.');

        $this->reset(['type', 'upload']);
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

            return;
        }

        try {
            app(DeleteSellerDocumentAction::class)->handle($document);
            session()->flash('success', 'Document withdrawn. Upload the replacement when you are ready.');
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    /**
     * The first invalid field in on-screen order, so the shared JS scrolls to
     * and highlights it. Two fields only, so the order is declared rather than
     * read off a FormConfig this screen does not have.
     */
    private function focusFirstInvalid(): void
    {
        foreach (['type', 'upload'] as $field) {
            if ($this->getErrorBag()->has($field)) {
                $this->dispatch('crud-focus-invalid', field: $field);

                return;
            }
        }
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:'.implode(',', SellerDocumentType::values())],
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
            'type.required' => 'Choose which document you are uploading.',
            'type.in' => 'That is not a document type ZooneOne asks for.',
            'upload.required' => 'Choose a file to upload.',
            'upload.mimes' => 'Upload a PDF, JPG or PNG. Scans and phone photos are both fine.',
            'upload.max' => 'That file is larger than 4 MB. Compress it or photograph it again.',
        ];
    }

    /**
     * Verified papers are dropped from the select: the seller cannot replace
     * one, so offering it would only be a dead end with an error at the end.
     *
     * @return array<string, string>
     */
    private function selectableTypes(Seller $store): array
    {
        $options = [];

        foreach (app(KycChecklist::class)->for($store) as $row) {
            if ($row['document']?->isVerified() === true) {
                continue;
            }

            $options[$row['type']->value] = $row['type']->label();
        }

        return $options;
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
