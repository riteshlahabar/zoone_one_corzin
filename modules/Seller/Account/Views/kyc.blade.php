{{-- Account → KYC documents. Reachable at every status: a pending store is sent
     here, because these uploads are what a review waits on. --}}
@php
    use App\Enums\SellerDocumentType;
    use App\Support\IstDate;
@endphp

<div class="container-fluid">
    @if ($missing !== [])
        <div class="row">
            <div class="col-12">
                <div class="alert alert-light-danger" role="alert">
                    <strong>Still to upload:</strong>
                    {{ collect($missing)->map(fn ($type) => $type->label())->join(', ', ' and ') }}.
                    Use the form below.
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            @include('seller-account::partials.kyc-requirement', ['requirements' => $requirements, 'canTrade' => $canTrade])
        </div>
    </div>

    <div class="row">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Upload a document</h5>
                    <p class="f-light mb-0">
                        PDF, JPG or PNG, up to {{ (int) round($maxKilobytes / 1024) }} MB. Re-uploading
                        a document replaces the one it supersedes.
                    </p>
                </div>

                <form wire:submit="save" novalidate>
                    <div class="card-body">
                        @if ($typeOptions === [])
                            <p class="f-light mb-0">Every document has been verified. Nothing more is needed.</p>
                        @else
                            <div class="mb-3" data-crud-field="type">
                                <label class="form-label" for="field-type">
                                    Document type
                                    <span class="text-danger" aria-hidden="true">*</span>
                                    <span class="visually-hidden">required</span>
                                </label>
                                <select id="field-type" class="form-select @error('type') is-invalid @enderror"
                                    wire:model.live="type">
                                    <option value="">Select…</option>
                                    @foreach ($typeOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>

                                @error('type')
                                    <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
                                @enderror

                                @if (! $errors->has('type') && filled($type))
                                    <small class="form-text f-light">
                                        {{ SellerDocumentType::from($type)->hint() }}
                                    </small>
                                @endif
                            </div>

                            <div data-crud-field="upload">
                                <label class="form-label" for="field-upload">
                                    File
                                    <span class="text-danger" aria-hidden="true">*</span>
                                    <span class="visually-hidden">required</span>
                                </label>
                                <input id="field-upload" type="file" wire:model="upload"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    class="form-control @error('upload') is-invalid @enderror">

                                @error('upload')
                                    <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
                                @enderror

                                <div wire:loading wire:target="upload">
                                    <small class="form-text f-light">Reading the file…</small>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($typeOptions !== [])
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary"
                                wire:loading.attr="disabled" wire:target="save,upload">
                                <span wire:loading.remove wire:target="save">Upload</span>
                                <span wire:loading wire:target="save">Uploading…</span>
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Your documents</h5>
                    <p class="f-light mb-0">A verified document is locked. Contact support if one is wrong.</p>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Document</th>
                                    <th>File</th>
                                    <th>Uploaded</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    @php($document = $row['document'])
                                    <tr wire:key="kyc-{{ $row['type']->value }}">
                                        <td>
                                            <span class="d-block">{{ $row['type']->label() }}</span>
                                            @if ($row['type']->isRequired())
                                                <span class="f-12 txt-danger">Required</span>
                                            @else
                                                <span class="f-12 f-light">If it applies</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($document === null)
                                                <span class="f-light">—</span>
                                            @else
                                                <span class="d-block">{{ $document->original_name }}</span>
                                                <span class="f-12 f-light">{{ $document->sizeForHumans() }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $document === null ? '—' : IstDate::date($document->created_at) }}</td>
                                        <td>
                                            @if ($document === null)
                                                <span class="badge badge-light-secondary">Not uploaded</span>
                                            @elseif ($document->isVerified())
                                                <span class="badge badge-light-success">Verified</span>
                                            @else
                                                <span class="badge badge-light-warning">Awaiting check</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($document !== null)
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a class="btn btn-outline-info d-inline-flex align-items-center gap-1"
                                                        href="{{ route('seller.kyc.document', ['document' => $document->id]) }}">
                                                        <i data-feather="download" class="icon-14"></i>
                                                        View
                                                    </a>

                                                    @if ($document->isEditable())
                                                        <button type="button"
                                                            class="btn btn-outline-danger d-inline-flex align-items-center gap-1"
                                                            data-crud-confirm
                                                            data-crud-title="Withdraw this document?"
                                                            data-crud-message="{{ $row['type']->label() }} will be removed and you will need to upload it again."
                                                            data-crud-button="Withdraw"
                                                            data-crud-action="withdraw"
                                                            data-crud-id="{{ $document->id }}">
                                                            <i data-feather="trash-2" class="icon-14"></i>
                                                            Withdraw
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('crud.confirm-modal')
</div>
