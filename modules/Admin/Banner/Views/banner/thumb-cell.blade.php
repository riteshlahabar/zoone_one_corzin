{{-- Home banner list → desktop thumbnail, plus the mobile one when set. --}}
<div class="d-flex align-items-end gap-2">
    <img src="{{ $row->imageUrl() }}" alt="Banner {{ $row->id }} (desktop)" loading="lazy"
        class="rounded border" style="width:72px;height:54px;object-fit:cover">
    @if ($row->mobileImageUrl())
        <img src="{{ $row->mobileImageUrl() }}" alt="Banner {{ $row->id }} (mobile)" loading="lazy"
            class="rounded border" style="width:30px;height:54px;object-fit:cover">
    @endif
</div>
