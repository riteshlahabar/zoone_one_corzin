@forelse ($row->lines as $requestLine)
    <div class="f-12">{{ $requestLine->orderLine?->item_name }} &times; {{ $requestLine->qty }}</div>
@empty
    <span class="f-light">—</span>
@endforelse
