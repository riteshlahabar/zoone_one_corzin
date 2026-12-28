{{--
    The two strips of Catalog\Livewire\RelatedItems. Expects: $item (null once
    it left the shop), $fromStore and $related, its lists without a repeat,
    $inCart, item id => quantity in the cart, and $bookable, the ids of the
    services a booking can start for.
--}}
<div>
    @if ($item !== null)
        @include('customer::catalog.detail-related', [
            'strip' => $fromStore,
            'heading' => 'More from '.$item->seller->store_name,
            'intro' => 'Other items this store has on sale now.',
            'moreUrl' => route('customer.store', ['id' => $item->seller->id]),
        ])

        @include('customer::catalog.detail-related', [
            'strip' => $related,
            'heading' => 'You may also like',
            'intro' => 'More from '.($item->category?->name ?? 'this category').' at local stores.',
            'moreUrl' => $item->category ? route('customer.catalog', ['category' => $item->category->slug]) : null,
        ])
    @endif
</div>

@include('customer::shell.notify-script')
