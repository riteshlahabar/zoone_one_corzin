{{-- A new variation of an approved product that customers do not see yet
     (EditsWaitingVariants). Expects: $entry, $variable, $food, $refused. --}}
@php
    use App\Support\ItemPhotoUrl;
    use App\Support\Money;
    $url = ItemPhotoUrl::for($entry['photos'][0] ?? null);
@endphp
<tr wire:key="waiting-variant-{{ $entry['key'] }}">
    @if ($variable)
        <td>
            @if ($url)
                <span class="d-inline-flex align-items-center gap-1">
                    <x-viewer.thumb :src="$url" :small="ItemPhotoUrl::small($entry['photos'][0])" :title="$entry['label']" group="variations" width="40" height="40" class="rounded object-fit-cover" />
                    @if (count($entry['photos']) > 1)<span class="f-light f-12">+{{ count($entry['photos']) - 1 }}</span>@endif
                </span>
            @else
                <span class="f-light f-12">Main photos</span>
            @endif
        </td>
    @endif
    <td>
        {{ $entry['label'] }}
        <span class="badge badge-light-{{ $refused ? 'danger' : 'warning' }} ms-1">{{ $refused ? 'Rejected' : 'New, waiting for approval' }}</span>
    </td>
    <td class="text-end">{{ $entry['compare_at_price_paise'] === null ? '—' : Money::fromPaise($entry['compare_at_price_paise'])->format() }}</td>
    <td class="text-end">{{ Money::fromPaise($entry['price_paise'])->format() }}</td>
    @unless ($food)
        <td>{{ $entry['sku'] ?? '—' }}</td>
        <td class="text-end">{{ $entry['stock_qty'] ?? '—' }}</td>
    @endunless
    <td class="text-center"><span class="badge badge-light-secondary">Not yet</span></td>
    <td class="text-end text-nowrap">
        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="editWaiting('{{ $entry['key'] }}')">Edit</button>
        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeWaiting('{{ $entry['key'] }}')">Remove</button>
    </td>
</tr>
