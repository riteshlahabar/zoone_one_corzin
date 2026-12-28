{{-- The rooms picked, or the rooms of a booking, each with its cover photo. Expects: $given (list of [name, photos]) --}}
<ul class="given" data-given-rooms>
    @foreach ($given as [$name, $photos])
        <li>
            <img src="{{ \App\Support\ItemPhotoUrl::small($photos[0] ?? null) ?? asset('assets/customer/placeholder.svg') }}" alt="">
            <b>{{ $name }}</b>
        </li>
    @endforeach
</ul>
