{{-- Home banner list → where the banner links. A target that no longer qualifies shows in red. --}}
@php
    use App\Enums\HomeBannerLinkType;
    use App\Repositories\Contracts\BannerLinkTargetRepositoryContract;

    $type = $row->link_type;
    $label = $type->needsTarget() && $row->link_target_id
        ? app(BannerLinkTargetRepositoryContract::class)->label($type, (int) $row->link_target_id)
        : null;
@endphp
@if ($type === HomeBannerLinkType::None)
    <span class="f-light">No link</span>
@elseif ($type === HomeBannerLinkType::Url)
    <span class="f-12">{{ $type->label() }}:</span> <code class="f-12">{{ \Illuminate\Support\Str::limit((string) $row->link_url, 40) }}</code>
@elseif ($label !== null)
    <span class="f-12">{{ $type->label() }}:</span> {{ $label }}
@else
    <span class="text-danger f-12">{{ $type->label() }} #{{ $row->link_target_id }} — no longer available</span>
@endif
