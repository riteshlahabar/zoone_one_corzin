{{-- The design's empty state, shown when the customer holds no basket at all. --}}
<div class="empty">
    <div class="emoji" aria-hidden="true">&#128717;</div>
    <h2>Your cart is empty</h2>
    <p>Looks like you haven't added anything yet.</p>
    <a class="shopbtn" href="{{ route('customer.stores') }}">Explore Stores</a>
</div>
