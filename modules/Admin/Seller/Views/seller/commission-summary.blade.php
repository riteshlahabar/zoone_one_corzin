{{-- Read-only panel inside the override form: what applies today, and every
     override row written so far. Rendered through Field::view, so the form
     screen stays a config and writes no markup of its own. --}}
@php
    use App\Support\IstDate;

    ['slab' => $current, 'source' => $source] = $this->effectiveCommission();
    $overrides = $this->overrides();
    $byCategory = $this->commissionByCategory();
@endphp
@if (count($byCategory) > 0)
    {{-- Point 77: the rate each of the store's marketplace categories pays, and why. --}}
    <div class="table-responsive mb-3">
        <table class="table table-sm mb-0">
            <thead><tr><th>Category</th><th>Rate</th><th>Source</th></tr></thead>
            <tbody>
                @foreach ($byCategory as $row)
                    <tr>
                        <td>{{ $row['category'] }}</td>
                        <td>{{ $row['slab']?->ratePercent() ?? 'Not set' }}@if ($row['slab'] && ! $row['slab']->flatFee()->isZero()) + {{ $row['slab']->flatFee()->format() }}@endif</td>
                        <td>{{ $row['source'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
<div class="row g-3">
    @if ($current === null)
        <div class="col-12">
            <div class="alert alert-warning dark mb-0">
                <p class="mb-0">
                    No commission applies to this store yet — its business type has no default slab.
                    The override below will be the first rate it pays.
                </p>
            </div>
        </div>
    @else
        <div class="col-md-4">
            <p class="f-light f-12 mb-1">Rate</p>
            <p class="mb-0 f-w-500">{{ $current->ratePercent() }}
                <span class="f-light f-12">({{ $current->rate_bps }} bps)</span>
            </p>
        </div>
        <div class="col-md-4">
            <p class="f-light f-12 mb-1">Flat fee per order</p>
            <p class="mb-0 f-w-500">{{ $current->flatFee()->format() }}</p>
        </div>
        <div class="col-md-4">
            <p class="f-light f-12 mb-1">Source</p>
            <p class="mb-0 f-w-500">
                @if ($current->isSellerOverride())
                    <span class="badge badge-light-primary">{{ $source }}</span>
                @else
                    <span class="badge badge-light-secondary">{{ $source }}</span>
                @endif
                <span class="f-light f-12 d-block">
                    {{ $current->name }} · from {{ IstDate::date($current->effective_from) }}
                </span>
            </p>
        </div>
    @endif

    @if ($overrides->isNotEmpty())
        <div class="col-12">
            <p class="f-light f-12 mb-1">Override history</p>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Rate</th>
                            <th>Flat fee</th>
                            <th>From</th>
                            <th>To</th>
                            <th class="text-center">Active</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($overrides as $slab)
                            <tr wire:key="slab-{{ $slab->id }}">
                                <td>{{ $slab->ratePercent() }}</td>
                                <td>{{ $slab->flatFee()->format() }}</td>
                                <td>{{ IstDate::date($slab->effective_from) }}</td>
                                <td>{{ $slab->effective_to ? IstDate::date($slab->effective_to) : 'open' }}</td>
                                <td class="text-center">
                                    @if ($slab->is_active)
                                        <span class="badge badge-light-success">Yes</span>
                                    @else
                                        <span class="badge badge-light-secondary">No</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
