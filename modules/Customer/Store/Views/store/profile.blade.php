{{--
    `/stores/{id}` — one store's public profile.

    Content is the <main> of `zoone_one_vendor_store_profile.html` only; the
    shell owns the header, footer and toast. No Follow button here.
--}}
<main id="storeProfile" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.stores') }}" wire:navigate>Stores</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $store->store_name }}</b>
    </div>

    <section class="storecover">
        {{-- The seller's cover, its small copy on phones; the neutral placeholder when it has none. --}}
        @php([$cover, $smallCover] = [$store->coverUrl(), $store->smallCoverUrl()])
        <img src="{{ $cover ?? asset('assets/customer/placeholder.svg') }}"
            @if ($smallCover !== $cover) srcset="{{ $smallCover }} 800w, {{ $cover }} 1920w" sizes="(max-width: 1280px) 100vw, 1224px" @endif
            alt="{{ $store->store_name }} storefront" fetchpriority="high">
        <div class="covercopy">
            <span>LOCAL BUSINESS &bull; {{ mb_strtoupper(\App\Support\BusinessName::current()) }}</span>
            <h1>{{ $store->store_name }}</h1>
            <p>{{ $store->category?->name }} in {{ $store->city }}</p>
        </div>
    </section>

    <div class="profile-card">
        @if ($store->logoUrl())
            <img class="brandmark" src="{{ $store->smallLogoUrl() }}" alt="{{ $store->store_name }} logo">
        @else
            <span class="brandmark" aria-hidden="true">{{ mb_strtoupper(mb_substr($store->store_name, 0, 1)) }}</span>
        @endif
        <div class="identity">
            <h2>
                {{ $store->store_name }}
                <span class="verified">&check; VERIFIED BY {{ mb_strtoupper(\App\Support\BusinessName::current()) }}</span>
            </h2>
            <p>{{ $store->category?->name }}@if ($takesOrders) &middot; {{ $store->delivery_type->customerLabel() }}@endif</p>
        </div>

        <div class="stats">
            <div class="stat">
                <b>{{ $rating->isUnrated() ? 'New' : $rating->stars().' ★' }}</b>
                <span>{{ $rating->isUnrated() ? 'No reviews yet' : $rating->count.' '.\Illuminate\Support\Str::plural('review', $rating->count) }}</span>
            </div>
            <div class="stat">
                <b>{{ $shelfCount }}</b>
                <span>{{ \Illuminate\Support\Str::plural('Product', $shelfCount) }}</span>
            </div>
            <div class="stat">
                <b>{{ $store->minOrder()->format() }}</b>
                <span>Minimum order</span>
            </div>
            @if ($takesOrders)
                <div class="stat">
                    <b>{{ \App\Support\DeliveryText::offer($store) }}</b>
                    <span>{{ \App\Support\DeliveryText::pickupNote($store) ?? 'How you get it' }}</span>
                </div>
            @endif
            <div class="stat">
                <b>~{{ $store->prep_minutes }} min</b>
                <span>Prep time</span>
            </div>
            @if ($reach !== null && $reach['distance'] !== null)
                <div class="stat">
                    <b>{{ $reach['distance'] }}</b>
                    <span>From your address</span>
                </div>
            @endif
        </div>

        <div class="profile-actions">
            {{-- Lane B: favourite this store. Nested so this page owns nothing about favourites. --}}
            <livewire:customer.engagement.favourite-store-button :seller-id="$store->id" :key="'favourite-'.$store->id" />
            <a class="btn primary" target="_blank" rel="noopener noreferrer"
                href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($store->mapQuery()) }}">
                Directions &#8599;
            </a>
        </div>
    </div>

    <div class="quickinfo">
        <span class="{{ $store->isOpenNow() ? 'open' : 'shut' }}">
            &bull; <b>{{ $store->isOpenNow() ? 'Open now' : 'Closed now' }}</b>
        </span>
        <span>&#8982; {{ $store->city }}, {{ $store->state }} {{ $store->pincode }}</span>
        <span>&#9711; Today: {{ $store->tradingHours()->todayLabel() }} IST</span>
        @if ($takesOrders)
            <span>&#9635; <b>{{ $store->delivery_type->customerLabel() }}</b></span>
        @endif
    </div>

    <div class="content-layout">
        <section class="mainpanel">
            <div class="tabs" role="tablist">
                @foreach (\Modules\Customer\Store\Livewire\StoreProfile::TABS as $key => $label)
                    <button type="button" role="tab" class="tab {{ $tab === $key ? 'active' : '' }}"
                        aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                        wire:click="showTab('{{ $key }}')">{{ $label }}</button>
                @endforeach
            </div>

            @if ($tab === 'products')
                <div class="tabcontent">
                    <div class="sectiontitle">
                        <div>
                            <h3>Shop {{ $store->store_name }}</h3>
                            <p>Everything this store has on sale right now.</p>
                        </div>
                    </div>

                    @if ($shelf->isEmpty())
                        <div class="shelfempty">
                            <b>Nothing on sale here just now</b>
                            This store has no published items in stock at the moment.
                        </div>
                    @else
                        <div class="products">
                            @php($shelfHeading = null)
                            @foreach ($shelf as $item)
                                {{-- A heading wherever the subcategory changes (shelf is sorted by it). --}}
                                @php($itemShelf = $item->category?->name ?? 'More from this store')
                                @if ($itemShelf !== $shelfHeading)
                                    @php($shelfHeading = $itemShelf)
                                    <h4 class="shelfhead" data-shelf-heading>{{ $shelfHeading }}</h4>
                                @endif
                                <article class="product">
                                    {{-- The item's own image URL, else the neutral placeholder. --}}
                                    @php($photo = (string) (\App\Support\ItemPhotoUrl::small($item->image_path) ?? ''))
                                    @php($itemUrl = $item->publicUrl())
                                    @php($tag = \App\Support\PriceTag::for($item))
                                    <a href="{{ $itemUrl }}" wire:navigate tabindex="-1" aria-hidden="true">
                                        <img src="{{ preg_match('#^https?://#i', $photo) === 1 ? $photo : asset('assets/customer/placeholder.svg') }}"
                                            alt="{{ $item->name }}" loading="lazy">
                                    </a>
                                    <div class="productbody">
                                        <h4>@include('customer::catalog.food-dot', ['foodType' => $item->foodType()]) <a href="{{ $itemUrl }}" wire:navigate>{{ $item->name }}</a></h4>
                                        <span class="unit">{{ $item->unit_label }}</span>
                                        <div>@include('customer::catalog.price-tag', ['tag' => $tag])</div>
                                        <a class="smallbtn" wire:navigate href="{{ $itemUrl }}">
                                            @if ($item->kind === \App\Enums\ItemKind::Service)
                                                {{ $tag->quote ? 'Request Quote' : 'Book Now' }}
                                            @else
                                                View details
                                            @endif
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @include('customer::store.pager', ['paginator' => $shelf, 'noun' => 'item'])
                </div>
            @elseif ($tab === 'reviews')
                @include('customer::store.reviews-tab')
            @else
                <div class="tabcontent">
                    <div class="sectiontitle">
                        <div>
                            <h3>About this business</h3>
                            <p>What {{ \App\Support\BusinessName::current() }} holds on record for this store.</p>
                        </div>
                    </div>
                    @if (filled($store->description))
                        <p class="abouttext">{{ $store->description }}</p>
                    @endif
                    <div class="aboutgrid">
                        <div class="aboutbox">
                            <b>Business category</b>
                            <span>{{ $store->category?->name }}</span>
                        </div>
                        @if ($takesOrders)
                            <div class="aboutbox">
                                <b>How you get your order</b>
                                <span>{{ $store->delivery_type->customerLabel() }}</span>
                            </div>
                        @endif
                        <div class="aboutbox">
                            <b>{{ $delivers ? 'Delivery area' : 'Service area' }}</b>
                            <span>{{ app(\App\Support\CoverageSummary::class)->for($store) }}</span>
                        </div>
                        <div class="aboutbox">
                            <b>On {{ \App\Support\BusinessName::current() }} since</b>
                            <span>{{ \App\Support\IstDate::date($store->approved_at) ?: 'Recently approved' }}</span>
                        </div>
                    </div>
                </div>
            @endif
        </section>

        @include('customer::store.profile-sidebar', ['store' => $store, 'reach' => $reach, 'delivers' => $delivers])
    </div>
</main>

@include('customer::catalog.reviews-styles')
@push('styles')
    <style>
        /* Page CSS for /stores/{id}. Scoped to #storeProfile; shared
           primitives (.breadcrumb, .btn, .price, .field kit) come from
           chrome.css and are never restated here. */
        #storeProfile{padding-bottom:48px}
        #storeProfile .storecover{position:relative;height:255px;padding:0;border-radius:25px;overflow:hidden;background:var(--navy)}
        #storeProfile .storecover img{width:100%;height:100%;object-fit:cover;filter:brightness(.68)}
        #storeProfile .storecover:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(17,24,61,.8),transparent 80%)}
        /* bottom = the profile card's overlap (34px, 25px on phones) plus a gap, so the card never covers the text. */
        #storeProfile .covercopy{position:absolute;z-index:1;left:36px;right:36px;bottom:48px;color:var(--white)}
        #storeProfile .covercopy span{font-size:11px;font-weight:800;letter-spacing:1.7px;color:#FFC17C}
        #storeProfile .covercopy h1{font-family:var(--font-display);font-size:clamp(27px,4vw,43px);letter-spacing:-1.5px;margin:8px 0;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden;overflow-wrap:anywhere}
        #storeProfile .covercopy p{margin:0;font-size:13px;color:#E5E6F2}

        #storeProfile .profile-card{position:relative;z-index:2;display:flex;align-items:center;gap:16px;margin:-34px 24px 0;padding:19px 22px;border:1px solid var(--line);border-radius:var(--radius-md);background:var(--white);box-shadow:var(--shadow)}
        #storeProfile .brandmark{flex:0 0 76px;width:76px;height:76px;border-radius:17px;object-fit:cover;border:4px solid var(--white);box-shadow:0 4px 15px #111b5018;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-family:var(--font-display);font-size:30px;font-weight:900}
        #storeProfile .abouttext{margin:0 0 16px;font-size:13px;line-height:1.8;color:var(--muted);white-space:pre-line}
        #storeProfile .identity{min-width:0}
        #storeProfile .identity h2{font-family:var(--font-display);font-size:20px;color:var(--navy);margin:0 0 5px}
        #storeProfile .verified{display:inline-flex;align-items:center;gap:5px;margin-left:6px;color:var(--green);font-size:10px;font-weight:800}
        #storeProfile .identity p{margin:0;font-size:12px;color:var(--muted)}
        #storeProfile .stats{display:flex;gap:20px;margin-left:auto}
        #storeProfile .stat b{display:block;font-size:15px;color:var(--navy)}
        #storeProfile .stat span{font-size:10px;color:var(--muted)}
        #storeProfile .profile-actions{display:flex;gap:8px;margin-left:12px}

        #storeProfile .quickinfo{display:flex;gap:20px;flex-wrap:wrap;padding:17px 5px 20px;font-size:12px;color:var(--muted)}
        #storeProfile .quickinfo span{display:flex;align-items:center;gap:7px}
        #storeProfile .quickinfo .open{color:var(--green);font-weight:700}
        #storeProfile .quickinfo .shut{color:var(--muted);font-weight:700}

        #storeProfile .content-layout{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:22px;align-items:start}
        #storeProfile .mainpanel,#storeProfile .sidepanel{border:1px solid var(--line);border-radius:var(--radius-md);background:var(--white);box-shadow:var(--shadow-sm)}
        #storeProfile .mainpanel{padding:0}
        #storeProfile .tabs{display:flex;gap:5px;padding:10px 14px;border-bottom:1px solid var(--line);overflow:auto}
        #storeProfile .tab{white-space:nowrap;border:0;background:transparent;padding:13px 15px;border-radius:9px;color:var(--muted);font-size:12px;font-weight:800}
        #storeProfile .tab.active,#storeProfile .tab:hover{background:var(--purple-soft);color:var(--purple)}
        #storeProfile .tabcontent{padding:22px}
        #storeProfile .sectiontitle{display:flex;align-items:end;justify-content:space-between;gap:12px;margin-bottom:17px}
        #storeProfile .sectiontitle h3{font-family:var(--font-display);font-size:19px;color:var(--navy);margin:0}
        #storeProfile .sectiontitle p{margin:5px 0 0;font-size:12px;color:var(--muted)}

        #storeProfile .products{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
        #storeProfile .shelfhead{grid-column:1/-1;margin:8px 0 0;font-family:var(--font-display);font-size:15px;color:var(--navy)}
        #storeProfile .product{border:1px solid var(--line);border-radius:14px;overflow:hidden;transition:.2s}
        #storeProfile .product:hover{transform:translateY(-3px);box-shadow:var(--shadow)}
        #storeProfile .product img{width:100%;height:130px;object-fit:cover;background:var(--bg)}
        #storeProfile .productbody{padding:11px}
        #storeProfile .productbody h4{font-size:13px;color:var(--navy);margin:0 0 6px}
        #storeProfile .unit{display:block;margin-bottom:8px;font-size:11px;color:var(--muted)}
        #storeProfile .smallbtn{display:block;margin-top:10px;padding:8px;border-radius:8px;background:var(--purple-soft);color:var(--purple);text-align:center;font-size:11px;font-weight:800}
        #storeProfile .smallbtn:hover{background:var(--orange-soft);color:var(--orange-ink)}
        #storeProfile .shelfempty{padding:34px;border:1px dashed var(--line);border-radius:var(--radius-md);text-align:center;font-size:13px;color:var(--muted)}
        #storeProfile .shelfempty b{display:block;margin-bottom:7px;color:var(--navy)}

        #storeProfile .aboutgrid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        #storeProfile .aboutbox{padding:14px;border:1px solid var(--line);border-radius:12px;background:var(--surface)}
        #storeProfile .aboutbox b{display:block;margin-bottom:6px;font-size:11px;color:var(--navy)}
        #storeProfile .aboutbox span{font-size:12px;color:var(--muted);line-height:1.6}

        #storeProfile .sidepanel{padding:19px;margin-bottom:15px}
        #storeProfile .sidepanel h3{font-family:var(--font-display);font-size:14px;color:var(--navy);margin:0 0 14px}
        #storeProfile .hours{width:100%;border-collapse:collapse;font-size:12px}
        #storeProfile .hours td{padding:8px 0;border-bottom:1px solid var(--line);color:var(--muted)}
        #storeProfile .hours td:last-child{text-align:right;color:var(--ink);font-weight:700}
        #storeProfile .hours tr.today td{color:var(--purple);font-weight:800}
        #storeProfile .address{font-size:12px;color:var(--muted);line-height:1.6}
        #storeProfile .mapbox{display:grid;place-items:center;height:120px;margin-top:12px;border-radius:11px;background:linear-gradient(135deg,var(--purple-soft),var(--orange-soft));color:var(--purple);font-size:12px;font-weight:800}
        #storeProfile .side-cta{display:flex;gap:8px;margin-top:13px}
        #storeProfile .side-cta .btn{flex:1}
        #storeProfile .contactline{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--line);font-size:12px;color:var(--muted)}
        #storeProfile .contactline:last-child{border:0}
        #storeProfile .contactline i{display:grid;place-items:center;width:28px;height:28px;border-radius:9px;background:var(--purple-soft);color:var(--purple);font-style:normal}
        #storeProfile .reachline{padding:11px 12px;border-radius:11px;font-size:12px;font-weight:700;line-height:1.5}
        #storeProfile .reachline.yes{background:rgba(22,134,91,.08);color:var(--green)}
        #storeProfile .reachline.no{background:var(--orange-soft);color:var(--amber)}

        #storeProfile .pager{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:20px}
        #storeProfile .pagebtn{padding:11px 16px;border:1px solid var(--line);border-radius:12px;background:var(--white);color:var(--purple);font-size:12px;font-weight:800}
        #storeProfile .pagebtn[disabled]{opacity:.5;cursor:not-allowed;color:var(--muted)}
        #storeProfile .pagecount{font-size:12px;color:var(--muted)}

        @media(max-width:950px){
            #storeProfile .content-layout{grid-template-columns:1fr}
            #storeProfile .sidecols{display:grid;grid-template-columns:1fr 1fr;gap:14px}
            #storeProfile .profile-card{flex-wrap:wrap}
            #storeProfile .profile-actions{margin-left:0}
        }
        @media(max-width:760px){
            #storeProfile .storecover{height:220px;border-radius:19px}
            #storeProfile .covercopy{left:20px;right:20px;bottom:37px}
            #storeProfile .covercopy h1{-webkit-line-clamp:3}
            #storeProfile .profile-card{margin:-25px 9px 0;padding:14px;gap:10px}
            #storeProfile .brandmark{flex-basis:58px;width:58px;height:58px;border-radius:13px;font-size:22px}
            #storeProfile .stats{width:100%;margin:4px 0 0;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
            #storeProfile .profile-actions{width:100%}
            #storeProfile .profile-actions .btn{flex:1 1 auto;padding:13px 12px;white-space:nowrap}
            #storeProfile .products{grid-template-columns:repeat(2,minmax(0,1fr))}
            #storeProfile .sidecols{grid-template-columns:1fr}
            #storeProfile .aboutgrid{grid-template-columns:1fr}
            #storeProfile .pager{justify-content:center}
        }
    </style>
@endpush
