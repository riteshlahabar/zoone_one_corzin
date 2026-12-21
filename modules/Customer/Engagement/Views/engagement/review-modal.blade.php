{{-- The write / edit review modal. State lives on WritesAReview. --}}
@if ($modalOpen)
    <div class="rv-overlay" role="dialog" aria-modal="true" aria-labelledby="rv-title"
        wire:keydown.escape="closeReview">
        <form class="rv-modal" wire:submit="saveReview">
            <h3 id="rv-title">{{ $editingReviewId ? 'Edit your review' : 'Write a review' }}</h3>
            <p class="sub">{{ $reviewSubject }}</p>

            <div class="field" data-field="rating">
                <label>Your rating<span class="req">*</span></label>
                <div class="rv-starpick" role="radiogroup" aria-label="Rating">
                    @for ($star = 1; $star <= 5; $star++)
                        <button type="button" role="radio" aria-checked="{{ $rating === $star ? 'true' : 'false' }}"
                            aria-label="{{ $star }} {{ $star === 1 ? 'star' : 'stars' }}"
                            class="@if ($star <= $rating) on @endif"
                            wire:click="$set('rating', {{ $star }})">&#9733;</button>
                    @endfor
                </div>
                @error('rating')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field" data-field="body">
                <label for="rv-body">Your review{{ $bodyOptional ? ' (optional)' : '' }}<span class="req" @if ($bodyOptional) hidden @endif>*</span></label>
                <textarea id="rv-body" rows="5" maxlength="2000" wire:model="body"
                    placeholder="What did you like? What could be better?"></textarea>
                @error('body')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="rv-modalfoot">
                <button type="button" class="btn light" wire:click="closeReview">Cancel</button>
                <button type="submit" class="btn primary" wire:loading.attr="disabled">
                    {{ $editingReviewId ? 'Save changes' : 'Publish review' }}
                </button>
            </div>
        </form>
    </div>
@endif
