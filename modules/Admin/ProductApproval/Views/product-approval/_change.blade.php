{{-- What the seller wants to change on a live product: only what differs. --}}
<div class="card" data-change-card>
    <div class="card-header pb-0">
        <h5 class="mb-1">What changes</h5>
        <p class="f-light mb-0">Customers see the current version until you approve. Price and stock of what is already on sale are not part of this.</p>
    </div>
    <div class="card-body">
        @if ($rows !== [])
            @include('admin::product-approval._compare-table', ['rows' => $rows])
        @endif

        @if ($photos !== null)
            <div class="row g-3 mt-1">
                <div class="col-md-6"><p class="f-w-600 mb-2">Photos now</p>
                    @include('admin::product-approval._photos', ['urls' => $photos['old'], 'group' => 'photos-old', 'title' => 'Photos now'])</div>
                <div class="col-md-6"><p class="f-w-600 mb-2">New photos</p>
                    @include('admin::product-approval._photos', ['urls' => $photos['new'], 'group' => 'photos-new', 'title' => 'New photos'])</div>
            </div>
        @endif

        @foreach ($variations as $index => $variation)
            <div class="border rounded p-3 mt-3">
                <p class="mb-2 text-break">
                    <span class="f-w-600">{{ $variation['name'] }}</span>
                    <span class="badge badge-light-{{ $variation['isNew'] ? 'success' : 'warning' }} ms-1">{{ $variation['isNew'] ? 'New variation' : 'Changed variation' }}</span>
                </p>
                @if ($variation['isNew'])
                    <div class="row g-2 mb-2">
                        @foreach ($variation['rows'] as $row)
                            <div class="col-6 col-md-4 text-break"><span class="f-light">{{ $row['label'] }}:</span> {{ $row['new'] }}</div>
                        @endforeach
                    </div>
                @elseif ($variation['rows'] !== [])
                    @include('admin::product-approval._compare-table', ['rows' => $variation['rows']])
                @endif
                @if ($variation['photos'] !== null)
                    <div class="row g-3 mt-1">
                        @unless ($variation['isNew'])
                            <div class="col-md-6"><p class="f-w-600 mb-2">Photos now</p>
                                @include('admin::product-approval._photos', ['urls' => $variation['photos']['old'], 'group' => 'variation-old-'.$index, 'title' => $variation['name']])</div>
                        @endunless
                        <div class="col-md-6"><p class="f-w-600 mb-2">{{ $variation['isNew'] ? 'Photos' : 'New photos' }}</p>
                            @include('admin::product-approval._photos', ['urls' => $variation['photos']['new'], 'group' => 'variation-new-'.$index, 'title' => $variation['name']])</div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
