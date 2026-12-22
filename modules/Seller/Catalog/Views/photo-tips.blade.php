{{-- Photo tips above a photo upload: short rules and right / wrong example
     pictures in the store's own words (StoreWords). A guide only: nothing here
     checks or blocks an upload. Open the first time; Hide tips closes every
     box on the page and is remembered in this browser (localStorage).
     Expects: $words (StoreWords). --}}
<div class="border rounded p-3 mb-3 bg-light" data-photo-tips wire:ignore
    x-data="{ open: localStorage.getItem('zoPhotoTips') !== 'hidden' }"
    x-on:photo-tips.window="open = $event.detail">
    <div class="d-flex justify-content-between align-items-center gap-2">
        <h6 class="f-w-600 mb-0"><i class="fa-solid fa-lightbulb txt-warning me-1" aria-hidden="true"></i> Photo tips</h6>
        <button type="button" class="btn btn-link btn-sm p-0" x-bind:aria-expanded="open"
            x-on:click="localStorage.setItem('zoPhotoTips', open ? 'hidden' : 'shown'); $dispatch('photo-tips', ! open)"
            x-text="open ? 'Hide tips' : 'Show tips'">Hide tips</button>
    </div>
    <div class="row g-3 mt-0" x-show="open" x-cloak>
        <div class="col-lg-5">
            <ul class="mb-0 ps-3" style="list-style: disc">
                @foreach ($words->photoTips as $tip)
                    <li class="mb-1">{{ $tip }}</li>
                @endforeach
            </ul>
        </div>
        <div class="col-lg-7">
            <div class="row row-cols-2 row-cols-sm-4 g-2">
                @foreach ($words->photoExamples as [$file, $right, $caption])
                    <figure class="col mb-0 text-center">
                        <div class="position-relative d-inline-block">
                            <img src="{{ asset('assets/images/photo-tips/'.$file) }}" alt="{{ $right ? 'Right' : 'Wrong' }}: {{ $caption }}"
                                width="120" height="90" loading="lazy" decoding="async"
                                class="img-fluid rounded border {{ $right ? 'border-success' : 'border-danger' }}">
                            <span class="badge rounded-pill position-absolute top-0 end-0 m-1 {{ $right ? 'badge-success' : 'badge-danger' }}" aria-hidden="true">
                                <i class="fa-solid {{ $right ? 'fa-check' : 'fa-xmark' }}"></i></span>
                        </div>
                        <figcaption class="f-12 mt-1 {{ $right ? 'txt-success' : 'txt-danger' }}">{{ $caption }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </div>
</div>
