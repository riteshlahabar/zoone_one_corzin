{{-- Admin → Product Approvals → one product (ProductApprovalReview). Everything
     the seller entered, read-only, and the two decisions. All text is escaped;
     only SpecificationText's own cleaned HTML is printed as it is. --}}
@php
    use App\Support\IstDate;
    $waiting = $item->awaitsApproval();
@endphp
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-body d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div class="text-break">
                        <h4 class="mb-1">{{ $item->name }}</h4>
                        <p class="f-light mb-0">
                            {{ $item->seller->store_name }} ·
                            {{ $item->category?->parent?->name }} › {{ $item->category?->name }}
                            @if ($item->approval_requested_at) · sent {{ IstDate::dateTime($item->approval_requested_at) }} @endif
                        </p>
                    </div>
                    <span class="badge badge-light-{{ $waiting ? 'warning' : ($item->rejection_reason ? 'danger' : 'success') }} f-14" data-approval-label>{{ $item->approval_label }}</span>
                </div>
            </div>

            @if ($request !== null)
                @include('admin::product-approval._change')
            @endif

            @include('admin::product-approval._product')
        </div>

        <div class="col-xl-4">
            <div class="card" data-crud-field="decision">
                <div class="card-header pb-0"><h5 class="mb-0">Decision</h5></div>
                <div class="card-body">
                    @if ($problem)
                        <div class="alert alert-light-danger" role="alert" data-decision-problem>{{ $problem }}</div>
                    @endif

                    @if ($waiting)
                        <p class="f-light">
                            @if ($request !== null)
                                Approving puts the new values live. Rejecting keeps what customers see now.
                            @else
                                Approving shows this product to customers while its store is published.
                            @endif
                        </p>
                        <button type="button" class="btn btn-success w-100 mb-4" wire:click="approve" wire:loading.attr="disabled">
                            <i class="fa-solid fa-check me-1"></i> Approve
                        </button>
                        <form wire:submit="reject" novalidate>
                            <div class="mb-2" data-crud-field="reason">
                                <label class="form-label" for="reject-reason">Reason for rejecting <span class="text-danger">*</span></label>
                                <textarea id="reject-reason" rows="4" maxlength="500" class="form-control @error('reason') is-invalid @enderror"
                                    wire:model="reason" placeholder="The seller is shown exactly this text."></textarea>
                                @error('reason')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-danger w-100" wire:loading.attr="disabled">
                                <i class="fa-solid fa-xmark me-1"></i> Reject
                            </button>
                        </form>
                    @else
                        <p class="f-light mb-0">Nothing is waiting for a decision on this product.</p>
                    @endif

                    @if (filled($item->rejection_reason))
                        <hr>
                        <p class="f-light f-12 mb-1">Rejected because</p>
                        <p class="mb-0 text-break" style="white-space: pre-line">{{ $item->rejection_reason }}</p>
                        <p class="f-light f-12 mb-0">
                            {{ ($request?->reviewedBy ?? $item->statusChangedBy)?->name }} ·
                            {{ IstDate::dateTime($request?->reviewed_at ?? $item->status_changed_at) }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Store</h5></div>
                <div class="card-body">
                    <p class="mb-1 f-w-600 text-break">{{ $item->seller->store_name }}</p>
                    <p class="f-light mb-2">{{ $item->seller->category?->name }}</p>
                    <a href="{{ route('admin.seller.review', ['id' => $item->seller_id]) }}" class="btn btn-light btn-sm" wire:navigate>Open store</a>
                </div>
            </div>
        </div>
    </div>
</div>
