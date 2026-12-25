{{-- The photos of a room type: the item photos field, with a place the page can
     scroll to when none is chosen. --}}
<div data-crud-field="photoOrder">
    @include('seller-catalog::photos-field', ['saveWith' => 'room type'])
</div>
