{{-- One Publish / Unpublish button per row (PublishesOwnItems). A row ZooneOne
     holds back gets a disabled Publish with the reason as its tooltip; the
     server re-checks every rule, so the disabled state is only a courtesy. --}}
@php($isLive = $row->status === \App\Enums\ItemStatus::Published)

@if ($isLive)
    <button type="button" class="btn btn-outline-warning btn-xs d-inline-flex align-items-center gap-1 text-nowrap"
        wire:click="unpublishItem({{ $row->getKey() }})" wire:loading.attr="disabled"
        title="Take it off the storefront (moves back to draft)">
        <i class="fa-solid fa-eye-slash" aria-hidden="true"></i> Unpublish
    </button>
@else
    @php($blocked = $this->publishBlockReason($row))

    @if ($blocked !== null)
        <span class="d-inline-block" tabindex="0" data-bs-toggle="tooltip" title="{{ $blocked }}">
            <button type="button" class="btn btn-success btn-xs d-inline-flex align-items-center gap-1 text-nowrap"
                disabled style="pointer-events:none" aria-label="Publish (unavailable: {{ $blocked }})">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Publish
            </button>
        </span>
    @else
        <button type="button" class="btn btn-success btn-xs d-inline-flex align-items-center gap-1 text-nowrap"
            wire:click="publishItem({{ $row->getKey() }})" wire:loading.attr="disabled"
            title="Put it live on the storefront">
            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Publish
        </button>
    @endif
@endif
