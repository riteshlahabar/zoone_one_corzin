{{-- Session flash banners, shared by every panel screen. A full-page Livewire
     screen that reports inside itself includes this too, and it renders before
     the layout does — the request flag keeps the banner to one copy. (@once
     cannot: Blade forgets it when the component's render finishes.) --}}
@unless (request()->attributes->get('flash_rendered'))
@php(request()->attributes->set('flash_rendered', true))
@foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'primary'] as $key => $variant)
    @if (session()->has($key))
        <div class="alert alert-{{ $variant }} dark alert-dismissible fade show" role="alert">
            <p class="mb-0">{{ session($key) }}</p>
            <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
@endunless
