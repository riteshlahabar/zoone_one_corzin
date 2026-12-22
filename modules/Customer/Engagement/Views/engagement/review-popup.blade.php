{{--
    The review popup (ReviewPopup). Empty until it opens.
    Expects: $checklist (ReviewChecklist|null), $itemNoun (Product, Dish or Service), $due, $ratings
--}}
<div>
    @if ($due)
        {{-- After the page has settled, and only if the customer is not in another popup or typing. --}}
        <span hidden x-data x-init="setTimeout(() => {
            const busy = [...document.querySelectorAll('.locpanel.open, .zv-open, [aria-modal=true], dialog[open]')].some((el) => el.getClientRects().length > 0);
            if ($el.isConnected && ! busy && ! /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName)) $wire.showDue();
        }, 1200)"></span>
    @endif

    @if ($checklist)
        @php($ordered = $checklist->source === \App\Enums\ReviewSource::Order)
        @php($visited = $checklist->source === \App\Enums\ReviewSource::TableBooking)
        @include('customer::engagement.review-popup-styles')
        <div class="rp-overlay" x-data x-trap="true" x-on:keydown.escape.window="$wire.later()">
            <form class="rp-box" role="dialog" aria-modal="true" aria-labelledby="rp-title" wire:submit="submit" novalidate>
                <div class="rp-head">
                    <div>
                        <h2 id="rp-title" tabindex="-1" autofocus>{{ $ordered ? 'How was your order?' : ($visited ? 'How was your visit?' : 'How was your service?') }}</h2>
                        <p>{{ $ordered ? 'Order' : ($visited ? 'Table booking' : 'Booking') }} {{ $checklist->reference }}</p>
                    </div>
                    <button type="button" class="rp-close" aria-label="Close" wire:click="later">&times;</button>
                </div>

                <div class="rp-body">
                    <p class="rp-note">Rate the shop{{ $visited ? '' : ' or '.($ordered ? 'at least one '.\Illuminate\Support\Str::lower($itemNoun) : 'the service') }}<span class="req">*</span>. Comments are optional.</p>

                    @foreach ($checklist->parts as $part)
                        @if ($part->isDone())
                            <div class="rp-part" wire:key="rp-{{ $part->key }}-done">
                                <span class="rp-kind">{{ $part->isStore() ? 'The shop' : $itemNoun }}</span>
                                <strong>{{ $part->name }}</strong>
                                <span class="rp-done">&check; Reviewed <span aria-hidden="true">{{ str_repeat('★', $part->rating) }}</span><span class="sr-only">{{ $part->rating }} out of 5</span></span>
                            </div>
                        @else
                            <fieldset class="rp-part" wire:key="rp-{{ $part->key }}">
                                <legend>
                                    <span class="rp-kind">{{ $part->isStore() ? 'The shop' : $itemNoun }}</span>
                                    <strong>{{ $part->name }}</strong>
                                </legend>
                                <div class="rp-stars" data-field="ratings.{{ $part->key }}">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <label x-bind:class="{ on: Number($wire.ratings['{{ $part->key }}']) >= {{ $star }} }">
                                            <input type="radio" class="sr-only" name="rp-{{ $part->key }}" value="{{ $star }}" wire:model="ratings.{{ $part->key }}">
                                            <span aria-hidden="true">&#9733;</span><span class="sr-only">{{ $star }} {{ $star === 1 ? 'star' : 'stars' }}</span>
                                        </label>
                                    @endfor
                                </div>
                                @error('ratings.'.$part->key)
                                    <span class="field-error" role="alert">{{ $message }}</span>
                                @enderror
                                <div class="field rp-comment" data-field="comments.{{ $part->key }}" x-show="$wire.ratings['{{ $part->key }}'] || $wire.comments['{{ $part->key }}']"
                                    @if (blank($ratings[$part->key] ?? null) && blank($comments[$part->key] ?? null)) style="display:none" @endif>
                                    <label for="rp-comment-{{ $part->key }}">Comment (optional)</label>
                                    <textarea id="rp-comment-{{ $part->key }}" rows="2" maxlength="2000" wire:model="comments.{{ $part->key }}"
                                        placeholder="{{ $part->isStore() ? ($visited ? 'Food, service, ambience…' : 'Service, packing, delivery…') : 'What did you like? What could be better?' }}"></textarea>
                                    @error('comments.'.$part->key)
                                        <span class="field-error" role="alert">{{ $message }}</span>
                                    @enderror
                                </div>
                            </fieldset>
                        @endif
                    @endforeach

                    @error('form')
                        <span class="field-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="rp-foot">
                    <button type="button" class="btn light" wire:click="later">Later</button>
                    <button type="submit" class="btn primary" wire:loading.attr="disabled" wire:target="submit">Submit review</button>
                </div>
            </form>
        </div>
    @endif
</div>
