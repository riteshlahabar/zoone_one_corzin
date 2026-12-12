{{-- A Simple product's older sizes or packs: a pointer to their card below. --}}
@php($count = $this->existingVariantCount())
<div class="d-flex flex-wrap align-items-center gap-3">
    <span class="badge badge-light-primary f-14">{{ $count }} {{ Str::plural('size or pack', $count) }}</span>
    <a href="#item-variants" class="btn btn-outline-primary btn-sm">
        <i class="fa-solid fa-layer-group me-1"></i> Manage them
    </a>
    <span class="f-light f-12">They are edited in the card at the bottom of this page.</span>
</div>
