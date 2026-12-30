{{-- Table Bookings → Timings & settings: the switch, the slot calendar and
     the clicked date's slots on the left; the form that makes slots and the
     closed dates on the right. Like Services → Time slots. --}}
<div class="container-fluid">
    @include('cuba.layouts.flash')
    <div class="row">
        <div class="col-xl-7">
            @include('seller-tablebooking::setup.switch')
            @include('seller-tablebooking::setup.calendar')
            @include('seller-tablebooking::setup.day')
        </div>
        <div class="col-xl-5">
            @include('seller-tablebooking::setup.form')
            @include('seller-tablebooking::setup.closures')
        </div>
    </div>

    @if ($target !== null && $task !== '')
        @include('seller-tablebooking::setup.dialog', ['slot' => $target])
    @endif

    @if ($bulk === 'dates' || ($bulk === 'ticked' && $tickedSlots->isNotEmpty()))
        @include('seller-shell::slots.bulk-dialog')
    @endif

    @include('seller-tablebooking::setup.styles')
</div>
