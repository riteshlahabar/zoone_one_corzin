{{-- One coloured stat tile. Expects: label, value, icon (fa-* name), tone
     (primary|info|warning|success|danger|secondary), optional sub and href. --}}
@php($href = $href ?? null)
@if ($href)
    <a href="{{ $href }}" class="text-decoration-none d-block h-100" wire:navigate>
@endif
<div class="card h-100 mb-0 sd-tile sd-{{ $tone }}">
    <div class="card-body d-flex align-items-center gap-3">
        <div class="sd-icon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></div>
        <div class="min-w-0">
            <p class="mb-1 f-light f-w-500 sd-label">{{ $label }}</p>
            <h3 class="mb-0 font-{{ $tone }}">{{ $value }}</h3>
            @isset($sub)
                <span class="f-12 f-light d-block mt-1">{{ $sub }}</span>
            @endisset
        </div>
    </div>
</div>
@if ($href)
    </a>
@endif
