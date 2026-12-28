{{--
    `/book/{id}/time` — step 3. Content is the <main> of
    `zoone_one_service_date_time.html`, scoped to #bookingSlot. Days are the
    dates the provider has a free slot on, inside the booking horizon; only free
    times are listed.
--}}
<main id="bookingSlot" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.services') }}" wire:navigate>Services</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.services.show', ['id' => $service->id]) }}" wire:navigate>{{ $service->name }}</a> &nbsp; / &nbsp;
        <a href="{{ route('customer.book', ['id' => $service->id]) }}" wire:navigate>Book a service</a> &nbsp; / &nbsp;
        <b>Date &amp; time</b>
    </div>

    @php($heroPhoto = \App\Support\ItemPhotoUrl::cssUrl($service->image_path))
    <section class="hero" @if ($heroPhoto) style="--hero-photo: {{ $heroPhoto }}" @endif>
        <div>
            <div class="eyebrow">STEP 03 &middot; PICK A TIME THAT WORKS</div>
            <h1>When should we come?</h1>
            <p>Choose a convenient date and available time slot for your service.</p>
        </div>
        <div class="service-pill"><small>SELECTED PROFESSIONAL</small><strong>{{ $service->seller->store_name }} &middot; Verified</strong></div>
    </section>

    @include('customer::service.steps', ['active' => 3])

    <div class="layout">
        <section>
            @include('customer::service.booking-services-problem')
            <div class="panel" data-field="date">
                <div class="panel-head">
                    <div><h2>Select your preferred date <span class="req">*</span></h2><p class="sub">Days the provider works are open. Choose the day that suits you.</p></div>
                    <span class="step-label">DATE</span>
                </div>
                <div class="provider-strip">
                    <span class="avatar monogram">{{ mb_substr($service->seller->store_name, 0, 1) }}</span>
                    <div><strong>{{ $service->seller->store_name }}</strong>
                        <small>&#9733; {{ $rating->isUnrated() ? 'New' : number_format($rating->average, 1) }} &middot; Verified professional &middot; {{ $service->seller->city }}</small></div>
                    <span class="verified">&check; SELECTED</span>
                </div>
                <div class="calendar-head">
                    <strong>{{ $monthStart->format('F Y') }}</strong>
                    <div class="monthnav">
                        <button type="button" aria-label="Previous month" wire:click="shiftMonth(-1)">&lsaquo;</button>
                        <span>{{ mb_strtoupper($monthStart->format('M Y')) }}</span>
                        <button type="button" aria-label="Next month" wire:click="shiftMonth(1)">&rsaquo;</button>
                    </div>
                </div>
                <div class="weekdays">@foreach (['MON','TUE','WED','THU','FRI','SAT','SUN'] as $w)<span>{{ $w }}</span>@endforeach</div>
                <div class="days">
                    @foreach ($days as $cell)
                        @if ($cell === null)
                            <div></div>
                        @else
                            <button type="button" class="day {{ $date === $cell['date'] ? 'selected' : '' }}" @disabled(! $cell['state']->canBePicked()) wire:click="pickDate('{{ $cell['date'] }}')">
                                <strong>{{ $cell['day'] }}</strong><small>{{ $cell['state']->label() }}</small></button>
                        @endif
                    @endforeach
                </div>
                @error('date') <span class="field-error">{{ $message }}</span> @enderror
                <div class="calendar-foot">You can book up to {{ \App\Booking\SlotCalendar::HORIZON_DAYS }} days ahead.</div>
            </div>

            <div class="panel" data-field="time">
                <div class="panel-head">
                    <div><h2>Choose a time slot <span class="req">*</span></h2>
                        <p class="sub">{{ $chosenDay ? $chosenDay->format('l').', '.\App\Support\IstDate::date($chosenDay) : 'Select a date to view available time slots.' }}</p></div>
                    <span class="step-label">TIME</span>
                </div>
                <div class="slothead"><strong>Available slots</strong><span>Local time &middot; India</span></div>
                <div class="slots">
                    @forelse ($timeSlots as $slot)
                        <button type="button" class="slot {{ $time === $slot['time'] ? 'selected' : '' }}" wire:click="pickTime('{{ $slot['time'] }}')">
                            {{ $slot['label'] }}<small>{{ $slot['period'] }}</small></button>
                    @empty
                        <p class="sub">{{ $chosenDay ? $noFreeTime : '' }}</p>
                    @endforelse
                </div>
                @foreach ($breakNotices as $notice)
                    <p class="sub break-notice" wire:key="break-{{ $loop->index }}">{{ $notice }}</p>
                @endforeach
                @error('time') <span class="field-error">{{ $message }}</span> @enderror
                <div class="note-field">
                    <label for="scheduleNote">SCHEDULING NOTES (OPTIONAL)</label>
                    <textarea id="scheduleNote" maxlength="300" wire:model="scheduleNote" placeholder="Let the provider know about arrival instructions or timing…"></textarea>
                </div>
            </div>
        </section>

        <aside class="side">
            <div class="panel">
                <div class="summary-top"><div class="sumicon">&#9638;</div><div><strong>Booking summary</strong><small>Your selected service and provider</small></div></div>
                @if ($bundle->hasSeveral())
                    @foreach ($bundle->services as $bundled)
                        <div class="sumrow"><span>{{ $bundled->service->name }} &middot; {{ $bundled->package->name }}<br>{{ $bundled->duration()->label() }}</span><b>{{ $bundled->price()->format() }}</b></div>
                    @endforeach
                    <div class="sumrow"><span>Total time</span><b>{{ $bundle->duration()->label() }}</b></div>
                @else
                    <div class="sumrow"><span>Service</span><b>{{ $service->name }}</b></div>
                    <div class="sumrow"><span>Package</span><b>{{ $package->name }}</b></div>
                @endif
                <div class="sumrow"><span>Provider</span><b>{{ $service->seller->store_name }}</b></div>
                <div class="sumrow"><span>Address</span><b>{{ $address ? $address->city.' · '.$address->pincode : 'At the provider' }}</b></div>
                <div class="sumrow"><span>Selected date</span><b>{{ $chosenDay ? \App\Support\IstDate::date($chosenDay) : 'Not selected' }}</b></div>
                <div class="sumrow"><span>Time slot</span><b>{{ $time !== '' ? \App\Support\IstDate::time($time) : 'Not selected' }}</b></div>
                <div class="line"></div>
                <div class="total"><span>{{ $bundle->hasSeveral() ? 'Price of '.count($bundle->services).' services' : 'Package price' }}</span><strong>{{ $bundle->price()->format() }}</strong></div>
                <div class="hint">Your booking is not sent yet. You can review every detail on the next step.</div>
                <button type="button" class="cta" wire:click="continue" wire:loading.attr="disabled" @disabled($date === '' || $time === '')>Continue to booking review &rarr;</button>
                @if ($date === '' || $time === '') <div class="selection-note">Select a date and time to continue</div> @endif
            </div>
            <div class="panel">
                <h2 style="margin-bottom:13px">Booking made easy</h2>
                <div class="benefits">
                    <div class="benefit"><span class="tick">&check;</span>Choose a slot that suits you</div>
                    <div class="benefit"><span class="tick">&check;</span>See the provider's answer in My bookings</div>
                    <div class="benefit"><span class="tick">&check;</span>Ask to reschedule any time before the visit</div>
                </div>
            </div>
        </aside>
    </div>
</main>

@push('styles')
    <style>
        #bookingSlot .break-notice{margin-top:10px}
        #bookingSlot .monogram{display:grid;place-items:center;background:#f0eaff;color:var(--purple);font-weight:900}
        @include('customer::service.css.booking-slot')
    </style>
@endpush
