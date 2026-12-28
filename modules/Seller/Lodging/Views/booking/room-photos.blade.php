{{-- The cover photo of each room of one booking. Expects: $booking (rooms.room, roomType) --}}
@php use App\Support\ItemPhotoUrl; @endphp
<div class="d-flex flex-wrap gap-2 my-2" data-room-photos>
    @foreach ($booking->rooms as $room)
        @php($photos = array_values(array_filter($booking->photosOf($room), fn (string $path): bool => ItemPhotoUrl::for($path) !== null)))
        @if ($photos !== [])
            <div class="text-center" style="width: 96px" wire:key="room-photo-{{ $room->id }}">
                <x-viewer.thumb :src="ItemPhotoUrl::for($photos[0])" :small="ItemPhotoUrl::small($photos[0])" :title="$room->title()" group="booked-rooms" class="rounded object-fit-cover" width="96" height="68" />
                <div class="f-12 text-truncate" title="{{ $room->title() }}">{{ $room->title() }}</div>
            </div>
        @endif
    @endforeach
</div>
