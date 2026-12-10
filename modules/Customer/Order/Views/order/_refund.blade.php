{{-- Refund / return request on a delivered order. Shown inside "Order support". --}}
@if ($refundRequest)
    <div class="detailrow">
        <div class="ico" aria-hidden="true">&#8634;</div>
        <div>
            <b>Refund request: {{ $refundRequest->status->label() }}</b>
            <p>
                {{ $refundRequest->reason->label() }}, raised {{ \App\Support\IstDate::dateTime($refundRequest->created_at) }} IST.
                @if ($refundRequest->approvedAmount())
                    {{ $refundRequest->approvedAmount()->format() }} refunded.
                @endif
                @if ($refundRequest->decision_note)
                    <br>{{ $refundRequest->decision_note }}
                @endif
            </p>
        </div>
    </div>
@elseif ($refundable)
    @if (! $requestingRefund)
        <div class="actionslist">
            <button type="button" class="btn ghost" wire:click="askForRefund">Request a refund / return</button>
        </div>
        <p class="hint">Open for {{ $refundWindowDays }} {{ Str::plural('day', $refundWindowDays) }} after delivery.</p>
    @else
        <form wire:submit="submitRefund" novalidate>
            <div class="field" data-field="refundReason">
                <label for="refund-reason">What went wrong?<span class="req">*</span></label>
                <select id="refund-reason" wire:model="refundReason">
                    <option value="">Choose a reason…</option>
                    @foreach ($refundReasons as $reason)
                        <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                    @endforeach
                </select>
                @error('refundReason') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field" data-field="refundNote">
                <label for="refund-note">Tell us more<span class="req">*</span></label>
                <textarea id="refund-note" rows="3" wire:model="refundNote"
                    placeholder="Which item, and what was wrong with it."></textarea>
                @error('refundNote') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field" data-field="refundPhoto">
                <label for="refund-photo">Photo (optional, JPG / PNG / WEBP, up to 4 MB)</label>
                <input id="refund-photo" type="file" accept="image/jpeg,image/png,image/webp" wire:model="refundPhoto">
                @error('refundPhoto') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="actionslist">
                <button type="submit" class="btn primary" wire:loading.attr="disabled">Send request</button>
                <button type="button" class="btn light" wire:click="dismissRefund">Never mind</button>
            </div>
        </form>
    @endif
@endif
