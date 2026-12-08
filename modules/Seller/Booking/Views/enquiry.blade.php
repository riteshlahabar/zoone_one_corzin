@php use App\Support\IstDate; @endphp
<div class="container-fluid">
    @include('cuba.layouts.flash')
    <div class="card">
        <div class="card-header pb-0">
            <h5 class="mb-1">{{ $enquiry->item?->name }}</h5>
            <p class="f-light mb-0">{{ $enquiry->customer?->name }} · asked {{ IstDate::dateTime($enquiry->created_at) }}</p>
        </div>
        <div class="card-body">
            <p class="mb-4" style="white-space:pre-line">{{ $enquiry->message }}</p>
            <form wire:submit="send" novalidate>
                <div data-crud-field="reply">
                    <label class="form-label" for="reply">Your reply <span class="text-danger">*</span></label>
                    <textarea id="reply" rows="5" maxlength="1000" class="form-control @error('reply') is-invalid @enderror" wire:model="reply"></textarea>
                    @error('reply')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                @if ($enquiry->replied_at)<p class="f-light f-12 mt-2 mb-0">Last replied {{ IstDate::dateTime($enquiry->replied_at) }}. Sending again replaces it.</p>@endif
                <button type="submit" class="btn btn-primary mt-3" wire:loading.attr="disabled">Send reply</button>
            </form>
        </div>
    </div>
</div>
