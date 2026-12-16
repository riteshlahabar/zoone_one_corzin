{{-- Vendor Management → one vendor (point 64): account, common KYC, decision, stores, history. --}}
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <h4 class="mb-1">{{ $account->owner->name }}</h4>
                        <p class="f-light mb-0">Vendor #{{ $account->id }} · registered {{ \App\Support\IstDate::date($account->created_at) }}</p>
                    </div>
                    <span class="badge badge-light-{{ $account->status->colour() }} f-14">{{ $account->status->label() }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ([
                            'Mobile' => $account->owner->phone ?: '—',
                            'Email' => $account->owner->email,
                            'GSTIN' => $account->gstin ?: '—',
                            'Bank account' => $account->bankAccount ? ($account->bankAccount->bank_name.' · '.$account->bankAccount->masked_account_number.($account->bankAccount->isVerified() ? ' (verified)' : ' (not verified)')) : 'Not added',
                            'Stores' => (string) $account->stores->count(),
                        ] as $label => $value)
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>
                    @if (filled($account->status_reason))
                        <div class="alert alert-light dark mt-3 mb-0">
                            <p class="mb-1 f-w-600">Reason given to the vendor</p>
                            <p class="mb-0">{{ $account->status_reason }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <h6 class="f-light text-uppercase mt-3">Common KYC documents</h6>
            @include('admin::seller.kyc-cards')

            <div class="card mt-3">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Stores</h5>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.vendor.listings', ['id' => $account->id]) }}" wire:navigate>Vendor Listings</a>
                </div>
                <div class="card-body table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>Store</th><th>Categories</th><th>Status</th><th>FSSAI</th><th class="text-end crud-pinned">Actions</th></tr></thead>
                        <tbody>
                            @forelse ($account->stores as $store)
                                <tr>
                                    <td><span class="crud-clamp f-w-600" title="{{ $store->store_name }}">{{ $store->store_name }}</span><div class="crud-under">{{ $store->businessType()?->label() ?? '—' }}</div></td>
                                    <td>{{ collect([$store->category, ...$store->extraCategories])->filter()->pluck('name')->unique()->implode(', ') ?: '—' }}</td>
                                    <td><span class="badge badge-light-{{ $store->status->colour() }}">{{ $store->status->label() }}</span>
                                        <span class="badge badge-light-{{ $store->is_published ? 'success' : 'secondary' }}">{{ $store->is_published ? 'Published' : 'Unpublished' }}</span>
                                        <div class="crud-under">{{ ($store->revenue_model ?? \App\Enums\RevenueModel::SubscriptionCommission)->label() }}</div></td>
                                    <td class="f-12" data-fssai-review="{{ $store->id }}" data-viewer-scope>
                                        {{-- Requirements 5.7, 11.9: review submitted FSSAI details. --}}
                                        @if ($store->businessType() !== \App\Enums\BusinessType::Food)
                                            —
                                        @else
                                            {{ $store->fssai ?: 'No number' }}
                                            @if ($doc = $store->fssaiDocument)
                                                · <a href="{{ route('admin.vendor.document', ['account' => $account->id, 'document' => $doc->id]) }}" aria-label="View FSSAI licence" data-viewer="FSSAI licence — {{ $store->store_name }}" data-viewer-type="{{ $doc->isImage() ? 'image' : 'pdf' }}" data-viewer-note="{{ $doc->original_name }}">View</a>
                                                · <span class="badge badge-light-{{ $doc->verified_at ? 'success' : ($doc->rejected_at ? 'danger' : 'warning') }}">{{ $doc->verified_at ? 'Verified' : ($doc->rejected_at ? 'Rejected' : 'To review') }}</span>
                                                @unless ($doc->verified_at)
                                                    <button type="button" class="btn btn-xs btn-outline-success" wire:click="verifyFssai({{ $doc->id }})" data-viewer-action="verify">Verify</button>
                                                @endunless
                                                @unless ($doc->rejected_at)
                                                    <button type="button" class="btn btn-xs btn-outline-danger" wire:click="$set('fssaiRejectId', {{ $doc->id }})" data-viewer-action="reject">Reject</button>
                                                @endunless
                                                @if ($fssaiRejectId === $doc->id)
                                                    <form wire:submit="rejectFssai" class="mt-1" novalidate>
                                                        <input type="text" class="form-control form-control-sm @error('fssaiReason') is-invalid @enderror" wire:model="fssaiReason" placeholder="Reason">
                                                        @error('fssaiReason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                                        <button type="submit" class="btn btn-xs btn-danger mt-1">Reject FSSAI</button>
                                                    </form>
                                                @endif
                                            @else
                                                · no document
                                            @endif
                                        @endif
                                    </td>
                                    <td class="text-end crud-pinned"><div class="panel-row-buttons">
                                        <a class="btn btn-xs btn-outline-primary" href="{{ route('admin.seller.review', ['id' => $store->id]) }}" wire:navigate>Store</a>
                                        <a class="btn btn-xs btn-outline-secondary" href="{{ route('admin.seller.listings', ['id' => $store->id]) }}" wire:navigate>Listings</a>
                                        <a class="btn btn-xs btn-outline-primary" href="{{ route('admin.seller.revenue', ['id' => $store->id]) }}" wire:navigate>Revenue</a>
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="f-light">No stores yet. The vendor adds stores after KYC approval.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Account decision</h5></div>
                <div class="card-body">
                    @if ($pendingDecision === null)
                        <div class="d-grid gap-2">
                            @if ($account->status === \App\Enums\SellerStatus::Pending)
                                <button type="button" class="btn btn-success" wire:click="approve" @disabled($kycUnmet !== [])>Approve vendor KYC</button>
                                <button type="button" class="btn btn-outline-danger" wire:click="askFor('reject')">Reject with a reason</button>
                            @elseif ($account->status === \App\Enums\SellerStatus::Approved)
                                <button type="button" class="btn btn-outline-secondary" wire:click="askFor('suspend')">Suspend with a reason</button>
                            @else
                                <button type="button" class="btn btn-success" wire:click="askFor('reactivate')">Reactivate with a note</button>
                            @endif
                        </div>
                        @php($approvedUnmet = $account->status === \App\Enums\SellerStatus::Approved)
                        @if ($kycUnmet !== [] && ($approvedUnmet || $account->status === \App\Enums\SellerStatus::Pending))
                            <div class="alert alert-warning dark mt-3 mb-0" data-kyc-unmet>
                                <p class="mb-1 f-w-600">{{ $approvedUnmet
                                    ? 'This approved vendor has required papers that are not verified. Its stores are hidden from customers until they are:'
                                    : 'Approval needs every required paper verified:' }}</p>
                                <ul class="mb-0 ps-3">
                                    @foreach ($kycUnmet as $row)
                                        <li>{{ $row['type']->label() }} — {{ $row['rejected'] ? 'rejected, waiting for a new upload' : ($row['uploaded'] ? 'uploaded, verify it' : 'not uploaded yet') }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <p class="f-light f-12 mt-3 mb-0">Suspending the account stops all of its stores; each store's own status is kept.</p>
                    @else
                        <div data-crud-field="reason">
                            <label class="form-label" for="decision-reason">Reason <span class="text-danger" aria-hidden="true">*</span></label>
                            <textarea id="decision-reason" rows="4" class="form-control @error('reason') is-invalid @enderror" wire:model="reason"
                                placeholder="The vendor is shown exactly this text."></textarea>
                            @error('reason')<div class="d-block invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-{{ ['reject' => 'danger', 'reactivate' => 'success'][$pendingDecision] ?? 'secondary' }}" wire:click="confirmDecision">Confirm {{ $pendingDecision }}</button>
                            <button type="button" class="btn btn-light" wire:click="cancelDecision">Cancel</button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">History</h5></div>
                <div class="card-body">
                    @forelse ($history as $event)
                        <div class="border-bottom py-2">
                            <span class="badge badge-light-{{ $event->event->colour() }}">{{ $event->event->label() }}</span>
                            <span class="f-12 f-light d-block">{{ \App\Support\IstDate::dateTime($event->created_at) }} · {{ $event->actor?->name ?? 'System' }}{{ $event->seller ? ' · '.$event->seller->store_name : '' }}</span>
                            @if (filled($event->details))<span class="f-12 d-block">{{ $event->details }}</span>@endif
                            @if ($event->reason)<span class="f-12 d-block">{{ $event->reason }}</span>@endif
                        </div>
                    @empty
                        <p class="f-light mb-0">Nothing yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
