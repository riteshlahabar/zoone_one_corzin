{{-- The photos of one new variation row (CollectsNewVariantPhotos): several files,
     thumbnails, Make cover and Remove; the first is the cover. Nothing is stored
     until the form is saved. Expects: $key (the row's own), $tiles, $countError. --}}
@php($model = 'variationPhotos.'.$key)
<div class="mt-3" data-crud-field="{{ $model }}">
    <label class="form-label mb-1" for="photos-{{ $key }}">Photos</label>
    @include('seller-catalog::photo-tips', ['words' => $this->words()])
    @if ($tiles !== [])
        <div class="d-flex flex-wrap gap-2 mb-2">
            @foreach ($tiles as $tile)
                <div wire:key="variation-photo-{{ $tile['token'] }}" data-crud-field="newPhotos.{{ $tile['token'] }}"
                    class="border rounded p-1 text-center {{ $loop->first ? 'border-primary' : '' }}" style="width: 96px">
                    <div class="position-relative">
                        @if ($tile['url'])
                            <x-viewer.thumb :src="$tile['url']" :title="$tile['name']" :group="'variation-'.$key" link-class="w-100" class="rounded"
                                style="height: 72px; width: 100%; object-fit: cover" />
                        @else
                            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 72px">
                                <i class="fa-solid fa-image f-light"></i></div>
                        @endif
                        @if ($loop->first)
                            <span class="badge badge-primary position-absolute top-0 start-0 m-1">Cover</span>
                        @endif
                    </div>
                    <div class="f-12 text-truncate" title="{{ $tile['name'] }}">{{ $tile['name'] }}</div>
                    @unless ($loop->first)
                        <button type="button" class="btn btn-link btn-sm p-0 f-12 d-block mx-auto"
                            wire:click="makeVariationCover('{{ $key }}', '{{ $tile['token'] }}')">Make cover</button>
                    @endunless
                    <button type="button" class="btn btn-link btn-sm p-0 f-12 text-danger d-block mx-auto"
                        wire:click="removeVariationPhoto('{{ $key }}', '{{ $tile['token'] }}')">Remove</button>
                    @error('newPhotos.'.$tile['token'])
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            @endforeach
        </div>
    @endif
    @include('crud.image-upload-button', ['id' => 'photos-'.$key, 'model' => $model, 'hasImage' => false, 'multiple' => true,
        'label' => 'Upload', 'invalid' => $errors->has($model) || $countError !== '',
        'disabled' => count($tiles) >= \App\Actions\Catalog\SaveItemPhotosAction::MAX])
    @foreach (array_filter([...$errors->get($model), $countError]) as $message)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @endforeach
    <small class="form-text f-light d-block">{{ count($tiles) }} of {{ \App\Actions\Catalog\SaveItemPhotosAction::MAX }} photos.</small>
</div>
