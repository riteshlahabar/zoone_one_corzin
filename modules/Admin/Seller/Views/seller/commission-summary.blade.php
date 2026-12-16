{{-- Read-only panel inside the override form: what applies today, and every
     override row written so far. Rendered through Field::view, so the form
     screen stays a config and writes no markup of its own. --}}
@php
    use App\Support\IstDate;

    $current = $this->effectiveSlab();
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
        <div class="col-12">
            <div class="statgrid mb-0">
                <x-panel.stat-card label="Rate" :value="$current->ratePercent()" icon="fa-percent" tone="primary" :hint="$current->rate_bps.' bps'" />
                <x-panel.stat-card label="Flat fee per order" :value="$current->flatFee()->format()" icon="fa-indian-rupee-sign" tone="info" />
                <x-panel.stat-card label="Source" :value="$current->isSellerOverride() ? 'Seller override' : 'Vertical default'" icon="fa-layer-group"
                    :tone="$current->isSellerOverride() ? 'success' : 'secondary'"
                    :hint="$current->name.' · from '.IstDate::date($current->effective_from)" />
            </div>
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
