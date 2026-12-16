{{-- Home banner list → desktop thumbnail, plus the mobile one when set. --}}
<div class="d-flex align-items-end gap-2">
    <x-viewer.thumb :src="$row->imageUrl()" :title="'Banner '.$row->id.' (desktop)'" :group="'banner-'.$row->id" loading="lazy"
        class="rounded border" style="width:72px;height:54px;object-fit:cover" />
    @if ($row->mobileImageUrl())
        <x-viewer.thumb :src="$row->mobileImageUrl()" :title="'Banner '.$row->id.' (mobile)'" :group="'banner-'.$row->id" loading="lazy"
            class="rounded border" style="width:48px;height:36px;object-fit:cover" />
    @endif
</div>
