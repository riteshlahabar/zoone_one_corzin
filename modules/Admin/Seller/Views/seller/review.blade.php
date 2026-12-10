@php
    use App\Support\IstDate;
@endphp
<div class="container-fluid">
    <div class="row">
        {{-- Store details --}}
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">{{ $seller->store_name }}</h4>
                        <p class="f-light mb-0">
                            {{ $seller->superCategory->name }} ·
                            applied {{ IstDate::date($seller->created_at) }}
                        </p>
                    </div>
                    <span class="badge badge-light-{{ $seller->status->colour() }} f-14">
                        {{ $seller->status->label() }}
                    </span>
                </div>

                <div class="card-body">
                    <div class="row g-3">
                        @foreach ([
        'Owner' => $seller->owner->name,
        'Owner email' => $seller->owner->email,
        'Phone' => $seller->phone,
        'Store email' => $seller->email ?: '—',
        'GSTIN' => $seller->gstin ?: '—',
        'FSSAI' => $seller->fssai ?: '—',
        'Address' => $seller->address_line,
        'City / State' => $seller->city . ', ' . $seller->state,
        'Pincode' => $seller->pincode,
        'Coordinates' => $seller->lat . ', ' . $seller->lng,
        'Sales coverage' => app(\App\Support\CoverageSummary::class)->for($seller),
        'Delivery' => $seller->delivery_type->label(),
        'Today\'s hours' => $seller->tradingHours()->todayLabel() . ' IST',
        'Prep time' => $seller->prep_minutes . ' min',
        'Minimum order' => $seller->minOrder()->format(),
        'Last active' => $seller->last_active_at ? IstDate::dateTime($seller->last_active_at) : '—',
    ] as $label => $value)
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    <hr>

                    <p class="f-light f-12 mb-1">Categories stocked</p>
                    @forelse ($seller->categories as $category)
                        <span class="badge badge-light-primary me-1">{{ $category->name }}</span>
                    @empty
                        <p class="mb-0">None selected yet.</p>
                    @endforelse

                    @if ($seller->status_reason)
                        <div class="alert alert-light dark mt-3 mb-0">
                            <p class="mb-1 f-w-600">Last decision</p>
                            <p class="mb-0">
                                {{ $seller->status_reason }}
                                <span class="f-light d-block f-12">
                                    {{ $seller->statusChangedBy?->name ?? 'System' }} ·
                                    {{ IstDate::dateTime($seller->status_changed_at) }}
                                </span>
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- KYC documents --}}
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">KYC documents</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Type</th>
                                    <th>File</th>
                                    <th>Size</th>
                                    <th>Uploaded</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($seller->documents->sortBy(fn ($doc) => array_search($doc->type, \App\Enums\SellerDocumentType::cases(), true)) as $document)
                                    <tr wire:key="doc-{{ $document->id }}">
                                        <td>
                                            {{ $document->type->label() }}
                                            @if ($document->type->isRequired())
                                                <span class="text-danger" title="Required">*</span>
                                            @endif
                                        </td>
                                        <td>{{ $document->original_name }}</td>
                                        <td>{{ $document->sizeForHumans() }}</td>
                                        <td>{{ IstDate::date($document->created_at) }}</td>
                                        <td class="text-center">
                                            @if ($document->isVerified())
                                                <span class="badge badge-light-success">Verified</span>
                                            @elseif ($document->isRejected())
                                                <span class="badge badge-light-danger">Rejected</span>
                                                <span class="d-block f-12 f-light">{{ $document->rejection_reason }}</span>
                                            @else
                                                <span class="badge badge-light-warning">Pending</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-info"
                                                href="{{ route('admin.seller.document', ['seller' => $seller->id, 'document' => $document->id]) }}">
                                                Open
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                wire:click="toggleDocument({{ $document->id }})">
                                                {{ $document->isVerified() ? 'Unverify' : 'Verify' }}
                                            </button>
                                            @unless ($document->isVerified() || $document->isRejected())
                                                <button type="button" class="btn btn-sm btn-outline-danger"
                                                    wire:click="askRejectDocument({{ $document->id }})">
                                                    Reject
                                                </button>
                                            @endunless
                                        </td>
                                    </tr>
                                    @if ($rejectingDocumentId === $document->id)
                                        <tr wire:key="doc-reject-{{ $document->id }}">
                                            <td colspan="6">
                                                <form wire:submit="rejectDocument" novalidate class="d-flex gap-2 align-items-start"
                                                    data-crud-field="documentReason">
                                                    <div class="flex-grow-1">
                                                        <label class="form-label" for="field-documentReason">
                                                            Reason shown to the seller
                                                            <span class="text-danger" aria-hidden="true">*</span>
                                                        </label>
                                                        <input id="field-documentReason" type="text" wire:model="documentReason"
                                                            class="form-control @error('documentReason') is-invalid @enderror"
                                                            placeholder="e.g. The photo is blurred — the number cannot be read.">
                                                        @error('documentReason')
                                                            <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                    <button type="submit" class="btn btn-danger mt-4">Reject document</button>
                                                    <button type="button" class="btn btn-light mt-4" wire:click="cancelRejectDocument">Cancel</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 f-light">
                                            No documents uploaded yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Decisions --}}
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Decision</h5>
                    <p class="f-light mb-0">
                        Allowed from {{ $seller->status->label() }}:
                        @forelse ($seller->status->adminTransitions() as $target)
                            <span class="badge badge-light-{{ $target->colour() }}">{{ $target->label() }}</span>
                        @empty
                            nothing
                        @endforelse
                    </p>
                </div>

                <div class="card-body">
                    @if ($pendingDecision === null)
                        <div class="d-grid gap-2">
                            @foreach ($seller->status->adminTransitions() as $target)
                                @if ($target === \App\Enums\SellerStatus::Approved && $seller->status === \App\Enums\SellerStatus::Inactive)
                                    {{-- Coming back from the inactivity sweep is a verification, not an approval. --}}
                                    <button type="button" class="btn btn-success" wire:click="askFor('reactivate')">
                                        Reactivate after verifying
                                    </button>
                                @elseif ($target === \App\Enums\SellerStatus::Approved)
                                    {{-- KYC is compulsory: disabled until every required paper is verified. --}}
                                    <button type="button" class="btn btn-success" wire:click="approve"
                                        @disabled($kycUnmet !== [])>
                                        Approve this seller
                                    </button>
                                @elseif ($target === \App\Enums\SellerStatus::Rejected)
                                    <button type="button" class="btn btn-outline-danger"
                                        wire:click="askFor('reject')">
                                        Reject with a reason
                                    </button>
                                @elseif ($target === \App\Enums\SellerStatus::Suspended)
                                    <button type="button" class="btn btn-outline-secondary"
                                        wire:click="askFor('suspend')">
                                        Suspend with a reason
                                    </button>
                                @endif
                            @endforeach
                        </div>

                        @if ($kycUnmet !== [])
                            <div class="alert alert-warning dark mt-3 mb-0">
                                <p class="mb-1 f-w-600">KYC is compulsory — approval is blocked until these are verified:</p>
                                <ul class="mb-0 ps-3">
                                    @foreach ($kycUnmet as $row)
                                        <li>{{ $row['type']->label() }} — {{ $row['rejected'] ? 'rejected, waiting for the seller to re-upload' : ($row['uploaded'] ? 'uploaded, verify it below' : 'not uploaded yet') }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @elseif ($seller->hasPendingKyc())
                            <div class="alert alert-light-warning mt-3 mb-0">
                                <p class="mb-0">Required KYC is verified. An optional document is still unchecked.</p>
                            </div>
                        @endif
                    @else
                        @php
                            $reactivating = $pendingDecision === 'reactivate';
                        @endphp
                        <div data-crud-field="reason">
                            <label class="form-label" for="decision-reason">
                                {{ $reactivating ? 'What you verified' : 'Reason' }}
                                <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <textarea id="decision-reason" rows="4"
                                class="form-control @error('reason') is-invalid @enderror"
                                wire:model="reason"
                                placeholder="{{ $reactivating
                                    ? 'How you confirmed this store is trading again — it is kept as the record of this decision.'
                                    : 'The seller is shown exactly this text.' }}"></textarea>
                            @error('reason')
                                <div class="d-block invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2 mt-3">
                            <button type="button"
                                class="btn btn-{{ ['reject' => 'danger', 'reactivate' => 'success'][$pendingDecision] ?? 'secondary' }}"
                                wire:click="confirmDecision">
                                Confirm {{ $reactivating ? 'reactivation' : $pendingDecision }}
                            </button>
                            <button type="button" class="btn btn-light" wire:click="cancelDecision">Cancel</button>
                        </div>
                    @endif
                </div>

                <div class="card-footer">
                    <a href="{{ route('admin.seller.index') }}" class="btn btn-link p-0" wire:navigate>
                        ← Back to sellers
                    </a>
                </div>
            </div>

            {{-- Settings an admin may change on an existing store. --}}
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Store settings</h5>
                    <p class="f-light mb-0">Changed by admin, not by the applicant.</p>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('admin.seller.zone', ['id' => $seller->id]) }}"
                            class="btn btn-outline-secondary d-flex justify-content-between align-items-center"
                            wire:navigate>
                            <span>Zone and trading hours</span>
                            <span class="f-light f-12">Location</span>
                        </a>
                        <a href="{{ route('admin.seller.commission', ['id' => $seller->id]) }}"
                            class="btn btn-outline-primary d-flex justify-content-between align-items-center"
                            wire:navigate>
                            <span>Commission override</span>
                            <span class="f-light f-12">
                                {{ $seller->commission_slabs_count === 0 ? 'vertical default' : 'overridden' }}
                            </span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- History: every recorded action on this account (seller_account_events). --}}
    <div class="row">
        <div class="col-12 px-0">
            <livewire:admin.seller-account-history :seller-id="$seller->id" :key="'seller-history-'.$seller->id" />
        </div>
    </div>
</div>
