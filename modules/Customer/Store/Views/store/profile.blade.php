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
        {{-- The seller's cover, its small copy on phones; else the full shop photograph or the neutral placeholder. --}}
        @php($srcset = $store->coverSrcset())
        <img src="{{ $store->coverUrl() ?? asset('assets/customer/placeholder.svg') }}"
            @if ($srcset !== null) srcset="{{ $srcset }}" sizes="(max-width: 1280px) 100vw, 1224px" @endif
            alt="{{ $store->store_name }} storefront" fetchpriority="high">
        <div class="covercopy">
            <span>LOCAL BUSINESS &bull; {{ mb_strtoupper(\App\Support\BusinessName::current()) }}</span>
            <h1>{{ $store->store_name }}</h1>
            <p>{{ $store->category?->name }} in {{ $store->city }}</p>
        </div>
    </section>

    @include('customer::store.profile-card')

    <div class="quickinfo">
        <span class="{{ $store->isOpenNow() ? 'open' : 'shut' }}">
            &bull; <b>{{ $store->isOpenNow() ? 'Open now' : 'Closed now' }}</b>
        </span>
        <span>&#8982; {{ $store->city }}, {{ $store->state }} {{ $store->pincode }}</span>
        <span>&#9711; Today: {{ $store->tradingHours()->todayLabel() }} IST</span>
    </div>

    <livewire:customer.store.store-offers :store-id="$store->id" :key="'offers-'.$store->id" />

    <div class="content-layout">
        <section class="mainpanel">
            <div class="tabs" role="tablist">
                @foreach (\Modules\Customer\Store\Livewire\StoreProfile::TABS as $key => $label)
                    @continue($isLodge && $key === 'reviews')
                    <button type="button" role="tab" class="tab {{ $tab === $key ? 'active' : '' }}"
                        aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                        wire:click="showTab('{{ $key }}')">{{ $key === 'products' ? \Illuminate\Support\Str::plural($listingNoun) : $label }}</button>
                @endforeach
            </div>

            @if ($tab === 'products' && $isLodge)
                @include('customer::lodging.store-rooms')
            @elseif ($tab === 'products')
                <div class="tabcontent">
                    <div class="sectiontitle withsearch">
                        <div>
                            <h3>Shop {{ $store->store_name }}</h3>
                            <p>Everything this store has on sale right now.</p>
                        </div>
                        @include('customer::store.shelf-search')
                    </div>

                    @if ($shelf->isEmpty() && trim($search) !== '')
                        <div class="shelfempty">No {{ \Illuminate\Support\Str::lower($listingNoun) }} matches that search.</div>
                    @elseif ($shelf->isEmpty())
                        <div class="shelfempty">
                            <b>Nothing on sale here just now</b>
                            This store has no published {{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::plural($listingNoun)) }}{{ $takesOrders ? ' in stock' : '' }} at the moment.
                        </div>
                    @else
                        @include('customer::store.profile-shelf')
                    @endif

                    @include('customer::store.pager', ['paginator' => $shelf, 'noun' => 'item'])
                </div>
            @elseif ($tab === 'reviews')
                @include('customer::store.reviews-tab')
            @else
                @include('customer::store.about-tab')
            @endif
        </section>

        @include('customer::store.profile-sidebar', ['store' => $store, 'reach' => $isLodge ? null : $reach, 'delivers' => $delivers])
    </div>

    @include('customer::store.added-bar')
</main>

@include('customer::catalog.reviews-styles')
@include('customer::shell.notify-script')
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

        @include('customer::store.profile-card-css')
        #storeProfile .abouttext{margin:0 0 16px;font-size:13px;line-height:1.8;color:var(--muted);white-space:pre-line}

        #storeProfile .quickinfo{display:flex;gap:20px;flex-wrap:wrap;padding:17px 5px 20px;font-size:12px;color:var(--muted)}
        #storeProfile .quickinfo span{display:flex;align-items:center;gap:7px}
        #storeProfile .quickinfo .open{color:var(--green);font-weight:700}
        #storeProfile .quickinfo .shut{color:var(--muted);font-weight:700}

        @include('customer::store.offers-css')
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

        @include('customer::store.profile-shelf-css')
        @include('customer::store.added-css')
        @if ($isLodge) @include('customer::lodging.photos-css') @include('customer::lodging.store-rooms-css') @endif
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
        }
        @media(max-width:760px){
            #storeProfile .storecover{height:220px;border-radius:19px}
            #storeProfile .covercopy{left:20px;right:20px;bottom:37px}
            #storeProfile .covercopy h1{-webkit-line-clamp:3}
            #storeProfile .sidecols{grid-template-columns:1fr}
            #storeProfile .aboutgrid{grid-template-columns:1fr}
            #storeProfile .pager{justify-content:center}
        }
    </style>
@endpush
