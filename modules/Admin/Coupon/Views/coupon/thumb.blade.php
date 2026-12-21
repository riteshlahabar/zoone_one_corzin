{{-- Column::view('image', …) on SellerCouponList: the offer image thumbnail. --}}
@if ($row->imageUrl())
    <x-viewer.thumb :src="$row->imageUrl()" :small="$row->smallImageUrl()" :title="$row->code.' offer image'" class="rounded border" width="64" height="32"
        style="object-fit:cover" loading="lazy" />
@else
    <span class="f-light f-12">—</span>
@endif
