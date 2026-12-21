@php
    use App\Enums\ReviewStatus;
    use App\Support\IstDate;
@endphp
<div class="container-fluid">
    @include('cuba.layouts.flash')

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">{{ $review->item?->name ?? 'Shop review' }}</h4>
                        <p class="f-light mb-0">{{ $review->seller?->store_name }} · written {{ IstDate::dateTime($review->created_at) }} IST</p>
                    </div>
                    <span class="badge badge-light-{{ $review->status->colour() }} f-14">{{ $review->status->label() }}</span>
                </div>
                <div class="card-body">
                    <p class="mb-2 f-18 text-warning" aria-label="{{ $review->rating }} out of 5">
                        {{ str_repeat('★', $review->rating) }}<span class="f-light">{{ str_repeat('☆', 5 - $review->rating) }}</span>
                    </p>
                    <p class="mb-4" style="white-space:pre-line">{{ filled($review->body) ? $review->body : 'No comment, stars only.' }}</p>

                    <div class="row g-3">
                        @foreach ([
                            'Customer' => $review->customer?->name ?? '—',
                            $review->booking ? 'Booking' : 'Order' => $review->booking?->reference ?? $review->order?->order_number ?? '—',
                            'Decided by' => $review->moderatedBy?->name ?? ($review->status === ReviewStatus::Published ? 'Auto (4★ or more)' : '—'),
                            'Decided at' => $review->moderated_at ? IstDate::dateTime($review->moderated_at) : '—',
                            'Hide reason' => $review->hide_reason?->label() ?? '—',
                        ] as $label => $value)
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">
                                    @if ($label === 'Booking')
                                        <a href="{{ route('admin.booking.show', ['id' => $review->booking_id]) }}" wire:navigate>{{ $value }}</a>
                                    @else
                                        {{ $value }}
                                    @endif
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Decision</h5></div>
                <div class="card-body">
                    @if (! $hiding)
                        <p class="f-light mb-3">
                            Publish genuine reviews, good or bad. Hide only abusive, fake, spam or
                            off-topic reviews — hiding honest criticism is not allowed.
                        </p>
                        <div class="d-grid gap-2">
                            @unless ($review->status === ReviewStatus::Published)
                                <button type="button" class="btn btn-success" wire:click="publish" wire:loading.attr="disabled">
                                    <i class="fa-solid fa-check me-1"></i> Publish
                                </button>
                            @endunless
                            @unless ($review->status === ReviewStatus::Hidden)
                                <button type="button" class="btn btn-outline-danger" wire:click="askHide">
                                    <i class="fa-solid fa-eye-slash me-1"></i> Hide…
                                </button>
                            @endunless
                        </div>
                    @else
                        <form wire:submit="hide" novalidate>
                            <label class="form-label" for="reason">Reason <span class="text-danger">*</span></label>
                            <select id="reason" class="form-select @error('reason') is-invalid @enderror" wire:model="reason">
                                <option value="">Choose a reason…</option>
                                @foreach ($reasons as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </select>
                            @error('reason')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <div class="d-flex gap-2 mt-3">
                                <button type="submit" class="btn btn-danger">Hide review</button>
                                <button type="button" class="btn btn-light" wire:click="cancelHide">Cancel</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
