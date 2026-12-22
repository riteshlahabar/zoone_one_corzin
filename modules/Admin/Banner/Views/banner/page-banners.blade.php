{{-- Admin → Page Banners. The CRUD kit's table look over a fixed list of pages.
     Expects: $pages (PageBannerPage cases), $banners (PageBanner by page key), $notice (property). --}}
<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12">
            @if ($notice)
                <div class="alert alert-{{ $notice['variant'] }} dark" role="alert"
                    wire:key="page-banner-notice-{{ md5($notice['text']) }}">
                    <p class="mb-0">{{ $notice['text'] }}</p>
                </div>
            @endif
            <div class="card">
                <div class="card-header pb-0">
                    <h4 class="mb-0">Page banners</h4>
                    <p class="f-light mb-0">The image at the top of each page, shown without any text over it. Only the page's search box stays on it.
                        A page with no active banner shows its own colours.</p>
                </div>
                <div class="card-body">
                    <div class="table-responsive crud-scroll">
                        <table class="table table-hover table-bordernone align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Page</th>
                                    <th scope="col">Image</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end crud-pinned">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pages as $page)
                                    @php
                                        $banner = $banners[$page->value] ?? null;
                                        $active = (bool) $banner?->is_active;
                                    @endphp
                                    <tr wire:key="page-banner-{{ $page->value }}">
                                        <td class="f-w-600">{{ $page->label() }}</td>
                                        <td>
                                            @if ($banner?->imageUrl() || $banner?->mobileImageUrl())
                                                <div class="d-flex align-items-end gap-2">
                                                    @if ($banner->imageUrl())
                                                        <x-viewer.thumb :src="$banner->imageUrl()" :small="\App\Support\BannerImagePath::smallUrl($banner->image_path)" :title="$page->label().' banner (desktop)'"
                                                            :group="'page-banner-'.$page->value" loading="lazy" class="rounded border"
                                                            style="width:144px;height:38px;object-fit:cover" />
                                                    @endif
                                                    @if ($banner->mobileImageUrl())
                                                        <x-viewer.thumb :src="$banner->mobileImageUrl()" :small="\App\Support\BannerImagePath::smallUrl($banner->mobile_image_path)" :title="$page->label().' banner (mobile)'"
                                                            :group="'page-banner-'.$page->value" loading="lazy" class="rounded border"
                                                            style="width:38px;height:38px;object-fit:cover" />
                                                    @endif
                                                </div>
                                            @else
                                                <span class="f-light">No image yet</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-light-{{ $active ? 'success' : 'secondary' }}">{{ $active ? 'Active' : 'Inactive' }}</span>
                                        </td>
                                        <td class="text-end crud-pinned">
                                            <div class="action crud-row-actions" role="group">
                                                <a class="crud-row-action crud-row-action-view" href="{{ route($page->routeName()) }}" target="_blank" rel="noopener"
                                                    title="View page" aria-label="View the {{ $page->label() }} page"><i class="fa-solid fa-eye"></i></a>
                                                <a class="crud-row-action crud-row-action-edit" href="{{ route('admin.page-banner.edit', ['page' => $page->value]) }}" wire:navigate
                                                    title="Edit" aria-label="Edit the {{ $page->label() }} banner"><i class="fa-solid fa-pen-to-square"></i></a>
                                                <button type="button" class="crud-row-action crud-row-action-{{ $active ? 'deactivate' : 'activate' }}"
                                                    wire:click="setActive('{{ $page->value }}', {{ $active ? 'false' : 'true' }})" wire:loading.attr="disabled"
                                                    title="{{ $active ? 'Deactivate' : 'Activate' }}"
                                                    aria-label="{{ $active ? 'Deactivate' : 'Activate' }} the {{ $page->label() }} banner"><i class="fa-solid {{ $active ? 'fa-circle-pause' : 'fa-circle-play' }}"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
