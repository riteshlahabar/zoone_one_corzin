{{-- Account → KYC. One "KYC documents" table (an Upload button per row) and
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
                        <span class="text-danger">*</span> marks a required document. A verified document is locked;
                        contact support if one is wrong.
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
                                    <th>View</th>
                                    <th class="text-end">Upload</th>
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
                                                <span class="badge badge-light-warning">Pending</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($document !== null)
                                                <a class="btn btn-sm btn-outline-info d-inline-flex align-items-center gap-1"
                                                    href="{{ route('seller.kyc.document', ['document' => $document->id]) }}" target="_blank">
                                                    <i data-feather="eye" class="icon-14"></i> View
                                                </a>
                                            @else
                                                <span class="f-light">—</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($document?->isVerified())
                                                <span class="badge badge-light-success d-inline-flex align-items-center gap-1">
                                                    <i data-feather="lock" class="icon-14"></i> Locked
                                                </span>
                                            @else
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1"
                                                        wire:click="openUpload('{{ $row['type']->value }}')">
                                                        <i data-feather="upload" class="icon-14"></i>
                                                        {{ $document === null ? 'Upload' : 'Replace' }}
                                                    </button>

                                                    @if ($document !== null)
                                                        <button type="button" class="btn btn-outline-danger"
                                                            data-crud-confirm
                                                            data-crud-title="Withdraw this document?"
                                                            data-crud-message="{{ $row['type']->label() }} will be removed and you will need to upload it again."
                                                            data-crud-button="Withdraw"
                                                            data-crud-action="withdraw"
                                                            data-crud-id="{{ $document->id }}"
                                                            aria-label="Withdraw {{ $row['type']->label() }}">
                                                            <i data-feather="trash-2" class="icon-14"></i>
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

    <div class="row">
        <div class="col-12">
            <livewire:seller.account.bank-details />
        </div>
    </div>

    @if ($uploadingType !== null)
        @include('seller-account::partials.kyc-upload-modal', ['type' => $uploadingType])
    @endif

    @include('crud.confirm-modal')
</div>
