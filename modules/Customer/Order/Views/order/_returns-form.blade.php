{{-- The request form, for the products still open. Expects: $order, $openQuantities, $requestTypes, $reasons --}}
<h2>{{ $order->refundRequests->isEmpty() ? 'Start a return or refund request' : 'Request another product' }}</h2>
<p class="sub">Select the item(s) you want us to review and share the reason. Only one request can be open at a time, so include every item that has a problem now.</p>

@include('customer::order._returns-orderhead')

<form wire:submit="submit" novalidate>
    <div data-field="include">
        <div class="vendor">{{ $order->seller->store_name }} &middot; {{ count($openQuantities) }} {{ Str::plural('item', count($openQuantities)) }}</div>

        @foreach ($order->lines->whereIn('id', array_keys($openQuantities)) as $line)
            @php $left = $openQuantities[$line->id]; @endphp
            <div class="item" wire:key="line-{{ $line->id }}">
                @include('customer::order._thumb', ['photo' => \App\Support\ItemPhotoUrl::smallForItem($line->item), 'name' => $line->item_name])
                <div>
                    <div class="itemname">{{ $line->item_name }}</div>
                    <div class="meta">{{ $line->unit_label }} &middot; Qty {{ $line->quantity }} &middot; {{ $line->unitPrice() }} each
                        @if ($left < $line->quantity) &middot; {{ $left }} can still be requested @endif
                    </div>
                    <div class="selectline">
                        <label class="selectline" style="margin:0">
                            <input type="checkbox" wire:model.live="include.{{ $line->id }}"> Include this item
                        </label>
                        @if (! empty($include[$line->id]) && $left > 1)
                            <span data-field="quantities.{{ $line->id }}">
                                <label for="qty-{{ $line->id }}">Qty<span class="req">*</span></label>
                                <input id="qty-{{ $line->id }}" class="qty" type="number" min="1" max="{{ $left }}"
                                    wire:model.live.debounce.400ms="quantities.{{ $line->id }}">
                            </span>
                        @endif
                    </div>
                    @error('quantities.'.$line->id) <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="price">{{ $line->lineTotal() }}</div>
            </div>
        @endforeach
        @error('include') <span class="field-error">{{ $message }}</span> @enderror
    </div>

    <div class="formgrid">
        <div class="field" data-field="requestType">
            <label for="requestType">Request type<span class="req">*</span></label>
            <select id="requestType" wire:model="requestType">
                @foreach ($requestTypes as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </select>
            @error('requestType') <span class="field-error">{{ $message }}</span> @enderror
        </div>
        <div class="field" data-field="reason">
            <label for="reason">Reason for request<span class="req">*</span></label>
            <select id="reason" wire:model="reason">
                <option value="">Select a reason</option>
                @foreach ($reasons as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
            @error('reason') <span class="field-error">{{ $message }}</span> @enderror
        </div>
        <div class="field full" data-field="note">
            <label for="details">Tell us more<span class="req">*</span></label>
            <textarea id="details" wire:model="note" maxlength="1000"
                placeholder="Describe the issue so the seller can help resolve it…"></textarea>
            <div class="hint">10 to 1000 characters. Please include useful details. Do not share passwords or payment PINs.</div>
            @error('note') <span class="field-error">{{ $message }}</span> @enderror
        </div>
        <div class="field full" data-field="photo">
            <label for="photo">Upload a photo (optional)</label>
            <label class="upload">＋ &nbsp; Add a product photo
                <input type="file" id="photo" accept="image/jpeg,image/png,image/webp" wire:model="photo">
                <span>JPG, PNG or WEBP &middot; One photo. {{ \App\Pictures\PictureStore::HINT }}</span>
            </label>
            <div class="hint" wire:loading wire:target="photo">Uploading…</div>
            <div class="hint" wire:loading.remove wire:target="photo">{{ $photo ? $photo->getClientOriginalName() : 'No file selected' }}</div>
            {{-- Preview before submitting (rule 5); a new pick replaces it, Remove clears it. --}}
            @if ($photo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile && $photo->isPreviewable() && ! $errors->has('photo'))
                <div wire:loading.remove wire:target="photo" style="margin-top:8px;display:flex;align-items:center;gap:10px">
                    <x-viewer.thumb :src="$photo->temporaryUrl()" title="Selected photo" alt="Selected photo preview"
                        style="width:96px;height:96px;object-fit:cover;border-radius:8px;border:1px solid var(--line, #ddd)" />
                    <button type="button" class="secondary" wire:click="$set('photo', null)">Remove</button>
                </div>
            @endif
            @error('photo') <span class="field-error">{{ $message }}</span> @enderror
            @include('crud.clear-failed-upload', ['model' => 'photo', 'class' => 'secondary'])
        </div>
    </div>

    <div class="actions">
        <a class="secondary" href="{{ route('customer.order', ['id' => $order->id]) }}">Back to order</a>
        <button class="primary" type="submit" wire:loading.attr="disabled" wire:target="submit,photo">Submit request &rarr;</button>
    </div>
</form>
