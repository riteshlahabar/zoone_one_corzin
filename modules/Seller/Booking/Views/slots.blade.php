{{-- Services → Time slots: the calendar and the clicked date's slots on the
     left, the form that makes slots on the right. --}}
<div class="container-fluid">
    @include('cuba.layouts.flash')
    <div class="row">
        <div class="col-xl-7">
            @include('seller-booking::slots.calendar')
            @include('seller-booking::slots.day')
        </div>
        <div class="col-xl-5">
            @include('seller-booking::slots.form')
        </div>
    </div>

    @if ($target !== null && $task !== '')
        @include('seller-booking::slots.dialog', ['slot' => $target])
    @endif

    @if ($bulk === 'dates' || ($bulk === 'ticked' && $tickedSlots->isNotEmpty()))
        @include('seller-shell::slots.bulk-dialog')
    @endif

    @include('seller-booking::slots.styles')
</div>
