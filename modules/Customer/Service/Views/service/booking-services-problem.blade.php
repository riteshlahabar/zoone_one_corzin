{{-- A chosen service that was switched off meanwhile, with the way back to change it. Expects: $service --}}
@error('moreServices')
    <div class="panel" data-field="moreServices">
        <span class="field-error" role="alert" style="margin:0">{{ $message }}
            <a href="{{ route('customer.book', ['id' => $service->id]) }}" wire:navigate style="color:var(--purple);font-weight:800">Edit your services</a></span>
    </div>
@enderror
