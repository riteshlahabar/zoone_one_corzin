{{-- Account → KYC. One "KYC documents" table (Add, View, Edit and Delete per row) and
     the bank details card below it. Reachable at every status: a pending store
     is sent here, because these uploads are what a review waits on. --}}
@php
    use App\Support\IstDate;
@endphp

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card" data-kyc-documents>
                <div class="card-header pb-0">
                    <h5 class="mb-0">KYC documents</h5>
                    <p class="f-light mb-0">
                        Upload each document separately — PDF, JPG or PNG, up to {{ (int) round($maxKilobytes / 1024) }} MB.
                        <span class="text-danger">*</span> marks a required document. You can edit or delete a
                        document at any time; an edited document is checked again.
                    </p>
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
                                    <tr wire:key="kyc-{{ $row['type']->value }}" data-kyc-row="{{ $row['type']->value }}">
                                        <td>
                                            <span class="d-block">
                                                {{ $row['type']->label() }}
                                                @if ($row['type']->isRequired())
                                                    <span class="text-danger" aria-hidden="true">*</span>
                                                    <span class="visually-hidden">required</span>
                                                @endif
                                            </span>
                                            <span class="f-12 f-light">{{ $row['type']->hint() }}</span>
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
                                            @elseif ($document->isRejected())
                                                <span class="badge badge-light-danger">Rejected</span>
                                                @if (filled($document->rejection_reason))
                                                    <span class="d-block f-12 txt-danger">{{ $document->rejection_reason }}</span>
                                                @endif
                                            @else
                                                <span class="badge badge-light-warning">{{ $document->statusLabel() }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex flex-nowrap gap-1">
                                                @if ($document === null)
                                                    <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1"
                                                        data-kyc-action="add" wire:click="openUpload('{{ $row['type']->value }}')"
                                                        aria-label="Add {{ $row['type']->label() }}">
                                                        <i data-feather="plus" class="icon-14"></i> Add
                                                    </button>
                                                @else
                                                    <a class="btn btn-sm btn-outline-info d-inline-flex align-items-center gap-1" data-kyc-action="view"
                                                        href="{{ route('seller.kyc.document', ['document' => $document->id]) }}" target="_blank"
                                                        aria-label="View {{ $row['type']->label() }}">
                                                        <i data-feather="eye" class="icon-14"></i> View
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"
                                                        data-kyc-action="edit" wire:click="openUpload('{{ $row['type']->value }}')"
                                                        aria-label="Edit {{ $row['type']->label() }}">
                                                        <i data-feather="edit-2" class="icon-14"></i> Edit
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"
                                                        data-kyc-action="delete"
                                                        data-crud-confirm
                                                        data-crud-title="Delete this document?"
                                                        data-crud-message="{{ $row['type']->label() }} and its file will be deleted for good.{{ $row['type']->isRequired() ? ' It is a required document, so you will need to add it again.' : '' }}{{ $kyc->tradingRestsOn($account, $document) ? ' Your stores will be hidden from customers until a new one is verified.' : '' }}"
                                                        data-crud-button="Delete"
                                                        data-crud-action="delete"
                                                        data-crud-id="{{ $document->id }}"
                                                        aria-label="Delete {{ $row['type']->label() }}">
                                                        <i data-feather="trash-2" class="icon-14"></i> Delete
                                                    </button>
                                                @endif
                                            </div>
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

    <div class="row">
        <div class="col-12">
            <livewire:seller.account.bank-details />
        </div>
    </div>

    @if ($uploadingType !== null)
        @include('seller-account::partials.kyc-upload-modal', ['type' => $uploadingType, 'editing' => $editing])
    @endif

    @include('crud.confirm-modal')
</div>
