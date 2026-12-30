{{-- The facilities of a room type or of the whole lodge, each an icon and a name.
     Expects: $facilities (list of App\Lodging\Facility, not empty). CSS: facilities-css --}}
<ul class="ldg-facilities">
    @foreach ($facilities as $facility)
        <li><span><x-lodging.facility-icon :icon="$facility->icon" /></span>{{ $facility->name }}</li>
    @endforeach
</ul>
