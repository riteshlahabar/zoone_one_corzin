@php
    use App\Support\IstDate;
    $sellsServices = ! \App\Support\SellerItemKinds::allows($seller, \App\Enums\ItemKind::Product);
    $notNeeded = 'Not needed for '.($seller->businessType() === \App\Enums\BusinessType::Lodging ? 'lodging' : 'services');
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
                            {{ $seller->category?->name ?? 'No category' }} ·
                            applied {{ IstDate::date($seller->created_at) }}
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @include('admin::seller.publish-cell', ['row' => $seller])
                        <span class="badge badge-light-{{ $seller->status->colour() }} f-14">
                            {{ $seller->status->label() }}
                        </span>
                    </div>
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
        'Area / locality' => $seller->address_line_2 ?: '—',
        'City / village' => $seller->city,
        'Landmark' => $seller->landmark ?: '—',
        'District' => $seller->district ?: '—',
        'State' => $seller->state,
        'Pincode' => $seller->pincode,
        'Coordinates' => $seller->hasLocation() ? $seller->lat . ', ' . $seller->lng : 'No map location yet',
        \App\Support\SellerItemKinds::type($seller)->areasLabel() => app(\App\Support\CoverageSummary::class)->for($seller),
        'Delivery' => $sellsServices ? $notNeeded : $seller->delivery_type->label(),
        'Today\'s hours' => $seller->tradingHours()->todayLabel() . ' IST',
        'Prep time' => $sellsServices ? $notNeeded : $seller->prep_minutes . ' min',
        'Minimum order' => $sellsServices ? $notNeeded : $seller->minOrder()->format(),
        'Last active' => $seller->last_active_at ? IstDate::dateTime($seller->last_active_at) : '—',
    ] as $label => $value)
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    <hr>

                    <p class="f-light f-12 mb-1">Marketplace category</p>
                    @if ($seller->category)
                        <span class="badge badge-light-primary me-1">{{ $seller->category->name }}</span>
                    @else
                        <p class="mb-0">None selected yet.</p>
                    @endif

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

            {{-- KYC documents: one card per type, opened in a modal on this page --}}
            @include('admin::seller.kyc-cards')
        </div>

        {{-- Decisions --}}
        <div class="col-xl-4">
            @includeWhen($seller->awaitsPublishApproval(), 'admin::seller.publish-request')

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
            </div>

            {{-- Settings an admin may change on an existing store. --}}
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Store settings</h5>
                    <p class="f-light mb-0">Changed by admin, not by the applicant.</p>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2 panel-linklist">
                        <a href="{{ route('admin.seller.zone', ['id' => $seller->id]) }}"
                            class="btn btn-outline-secondary d-flex justify-content-between align-items-center"
                            wire:navigate>
                            <span>Zone and trading hours</span>
                            <span class="f-light f-12">Location</span>
                        </a>
                        <a href="{{ route('admin.seller.listings', ['id' => $seller->id]) }}"
                            class="btn btn-outline-secondary d-flex justify-content-between align-items-center"
                            wire:navigate>
                            <span>Vendor listings</span>
                            <span class="f-light f-12">view only</span>
                        </a>
                        <a href="{{ route('admin.seller.category', ['id' => $seller->id]) }}"
                            class="btn btn-outline-secondary d-flex justify-content-between align-items-center"
                            wire:navigate>
                            <span>Marketplace category</span>
                            <span class="f-light f-12" title="{{ $seller->category?->name }}">{{ $seller->category?->name ?? 'not set' }}</span>
                        </a>
                        <a href="{{ route('admin.seller.commission', ['id' => $seller->id]) }}"
                            class="btn btn-outline-primary d-flex justify-content-between align-items-center"
                            wire:navigate>
                            <span>Commission override</span>
                            <span class="f-light f-12" title="{{ $commissionSource }}">
                                {{ $commissionSource }}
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
