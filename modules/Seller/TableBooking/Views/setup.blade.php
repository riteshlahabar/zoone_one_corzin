{{-- Table Bookings → Timings & settings. The closed dates card saves on its own. --}}
<div class="container-fluid">
    @include('cuba.layouts.flash')
    <div class="row">
        <div class="col-xl-8">
            @if ($live && $missing !== [])
                <div class="alert alert-light-warning" role="status">
                    <p class="mb-1 f-w-600">Customers cannot see “Book a Table” yet:</p>
                    <ul class="mb-0">@foreach ($missing as $step)<li>{{ $step }}</li>@endforeach</ul>
                </div>
            @endif

            <form class="card" wire:submit="save" novalidate>
                <div class="card-header pb-0">
                    <h4 class="mb-1">Timings &amp; settings</h4>
                    <p class="f-light mb-0">Booking a table is free for your customers. <a href="{{ route('seller.table-booking.tables') }}" wire:navigate>Manage your tables</a></p>
                </div>
                <div class="card-body">
                    <div class="mb-4" data-crud-field="enabled">
                        <div class="form-check form-switch">
                            <input class="form-check-input @error('enabled') is-invalid @enderror" type="checkbox" role="switch" id="enabled" wire:model="enabled">
                            <label class="form-check-label" for="enabled">Take table bookings</label>
                        </div>
                        @error('enabled')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4" data-crud-field="confirmation">
                        <span class="form-label d-block">Confirmation <span class="text-danger" aria-hidden="true">*</span></span>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" id="confirm-accept" value="accept" wire:model="confirmation">
                            <label class="form-check-label" for="confirm-accept">I accept or reject each booking</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" id="confirm-auto" value="auto" wire:model="confirmation">
                            <label class="form-check-label" for="confirm-auto">Confirm automatically when a table is free</label>
                        </div>
                        @error('confirmation')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4" data-crud-field="holdMinutes">
                        <label class="form-label" for="holdMinutes">How long a table is held <span class="text-danger" aria-hidden="true">*</span></label>
                        <select id="holdMinutes" class="form-select @error('holdMinutes') is-invalid @enderror" style="max-width:20rem" wire:model.live="holdMinutes">
                            @foreach ($holdOptions as $minutes => $label)<option value="{{ $minutes }}">{{ $label }}</option>@endforeach
                        </select>
                        @error('holdMinutes')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <h6 class="f-w-600 mb-1">Booking timings (IST)</h6>
                    <p class="f-light">Add one or more timings a day, such as lunch and dinner. A day without a timing takes no bookings. A timing that ends before it starts runs past midnight.</p>

                    @foreach ($days as $weekday => $day)
                        <div class="border-top py-3" wire:key="day-{{ $weekday }}">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span class="f-w-600">{{ $day }}@if ($sessions[$weekday] === []) <span class="f-light f-12 fw-normal">No bookings</span>@endif</span>
                                <span class="d-flex gap-2 flex-wrap">
                                    @if ($sessions[$weekday] !== [])
                                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="copyToAllDays({{ $weekday }})" aria-label="Copy the timings of {{ $day }} to all days">Copy to all days</button>
                                    @endif
                                    @if (count($sessions[$weekday]) < $maxPerDay)
                                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="addSession({{ $weekday }})" aria-label="Add a timing on {{ $day }}">
                                            <i class="fa-solid fa-plus" aria-hidden="true"></i> Add timing</button>
                                    @endif
                                </span>
                            </div>
                            @foreach ($sessions[$weekday] as $index => $session)
                                @php($field = "sessions.{$weekday}.{$index}")
                                <div class="row g-2 mt-1 align-items-start" wire:key="{{ $field }}">
                                    @foreach (['opens' => 'From', 'closes' => 'To'] as $end => $label)
                                        <div class="col-5 col-md-4" data-crud-field="{{ $field }}.{{ $end }}">
                                            <label class="form-label f-12 mb-1" for="s-{{ $weekday }}-{{ $index }}-{{ $end }}">{{ $label }} <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="s-{{ $weekday }}-{{ $index }}-{{ $end }}" type="time" class="form-control px-2 @error($field.'.'.$end) is-invalid @enderror" wire:model.live.blur="{{ $field }}.{{ $end }}">
                                            @error($field.'.'.$end)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                        </div>
                                    @endforeach
                                    <div class="col-2 col-md-1">
                                        <span class="form-label f-12 mb-1 d-block" aria-hidden="true">&nbsp;</span>
                                        <button type="button" class="btn btn-outline-danger px-2 w-100" wire:click="removeSession({{ $weekday }}, {{ $index }})" title="Remove" aria-label="Remove this timing on {{ $day }}">
                                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                    </div>
                                    @if (($hint = $this->sessionHint($weekday, $index)) !== '')
                                        <p class="col-12 f-light f-12 mb-0">{{ $hint }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">Save</button>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-1">Closed dates</h5>
                    <p class="f-light mb-0">No table bookings on these dates. Your shop's own <a href="{{ route('seller.store.timings') }}" wire:navigate>holidays</a> are always closed.</p>
                </div>
                <div class="card-body">
                    <form class="mb-3" wire:submit="addClosedDate" novalidate>
                        <div class="mb-2" data-crud-field="closedOn">
                            <label class="form-label" for="closedOn">Date <span class="text-danger" aria-hidden="true">*</span></label>
                            <input id="closedOn" type="date" min="{{ $today }}" class="form-control @error('closedOn') is-invalid @enderror" wire:model="closedOn">
                            @error('closedOn')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-2" data-crud-field="closedNote">
                            <label class="form-label" for="closedNote">Note</label>
                            <input id="closedNote" type="text" maxlength="100" placeholder="Private party" class="form-control @error('closedNote') is-invalid @enderror" wire:model="closedNote">
                            @error('closedNote')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="addClosedDate">Add date</button>
                    </form>
                    <ul class="list-group">
                        @forelse ($closures as $closure)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2" wire:key="closure-{{ $closure->id }}">
                                <span class="text-break">{{ \App\Support\IstDate::date($closure->closed_on) }}@if ($closure->note)<span class="f-light f-12 d-block">{{ $closure->note }}</span>@endif</span>
                                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeClosedDate({{ $closure->id }})" wire:confirm="Take table bookings on this date again?">Remove</button>
                            </li>
                        @empty
                            <li class="list-group-item f-light">No closed dates.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
