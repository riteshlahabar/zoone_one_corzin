{{--
    `/stores` — the public store directory.

    Content is the <main> of `zoone_one_vendor_store_listing.html` only. The
    header, the footer and the demo navigator of that file are not used: the
    shell owns the chrome. Shared primitives (.breadcrumb, section, .sectionhead,
    .kicker, .field, .field-error, .btn) come from chrome.css and are never
    redefined here; every colour, radius and shadow below is a token.
--}}
<main id="storeDirectory" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <b>Local Stores</b>
    </div>

    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow">SUPPORT LOCAL. DISCOVER MORE.</div>
            <h1>Find stores you'll<br>love, right nearby.</h1>
            <p>Explore trusted local businesses, discover what they stock and see how each one
                gets your order to you.</p>

            <div class="herofield" data-field="search">
                <label class="sr-only" for="storeSearch">Search local stores</label>
                <div class="herosearch">
                    <input id="storeSearch" type="search" maxlength="80"
                        wire:model.live.debounce.500ms="search"
                        placeholder="Search stores, city or pincode...">
                    <span class="herohint" wire:loading wire:target="search">Searching&hellip;</span>
                </div>
                @error('search')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="hero-art">
            {{-- Design placeholder image, kept as a placeholder. --}}
            <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=900"
                alt="A modern local retail store">
        </div>
    </section>

    <section>
        <div class="sectionhead">
            <div>
                <div class="kicker">Discover your neighbourhood</div>
                <h2>Browse stores by category</h2>
                <p>Find the right local store for everything on your list.</p>
            </div>
        </div>

        <div class="categories">
            <button type="button" class="cat {{ $superCategoryId === 0 ? 'active' : '' }}"
                wire:click="selectVertical(0)">
                <span aria-hidden="true">&#10022;</span>All stores
            </button>
            @foreach ($verticals as $vertical)
                <button type="button"
                    class="cat {{ $superCategoryId === (int) $vertical->id ? 'active' : '' }}"
                    wire:click="selectVertical({{ (int) $vertical->id }})">
                    <span aria-hidden="true">&#9638;</span>{{ $vertical->name }}
                </button>
            @endforeach
        </div>

        <div class="sectionhead" style="margin-top:26px">
            <div>
                <div class="kicker">Local businesses</div>
                <h2>Stores open to you on ZOONE ONE</h2>
                <p>{{ $stores->total() }} {{ \Illuminate\Support\Str::plural('store', $stores->total()) }}
                    listed{{ $search === '' ? '' : ' for “'.$search.'”' }}.</p>
            </div>
        </div>

        <div class="layout">
            @include('customer::store.directory-filters')

            <div>
                <div class="toolbar">
                    <p>Only stores ZOONE ONE has approved appear here.</p>
                    <div class="field sortfield" data-field="sort">
                        <label class="sr-only" for="storeSort">Sort stores</label>
                        <select id="storeSort" wire:model.live="sort">
                            @foreach ($sortOptions as $key => $label)
                                <option value="{{ $key }}">Sort: {{ $label }}</option>
                            @endforeach
                        </select>
                        @error('sort')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                {{--
                    Two messages. "Clear some filters" is no help when the
                    cause is the header's location, which clearFilters() does
                    not touch — so when one is set, say so and name the way out.
                --}}
                @if ($stores->isEmpty())
                    <div class="empty">
                        @if ($locationLabel !== null)
                            <b>No stores deliver to pincode {{ $locationLabel }}</b>
                            Choose &ldquo;Show everywhere&rdquo; in the location box at the top to browse every
                            store, or try a different search.
                        @else
                            <b>No stores match your filters</b>
                            Try a different search, or clear some filters.
                        @endif
                    </div>
                @else
                    <div class="stores">
                        @foreach ($stores as $store)
                            @include('customer::store.store-card', ['store' => $store])
                        @endforeach
                    </div>
                @endif

                @include('customer::store.pager', ['paginator' => $stores, 'noun' => 'store'])
            </div>
        </div>

        @if (Route::has('customer.categories'))
            <div class="trust">
                <div>
                    <h3>Discover more from your local community</h3>
                    <p>Browse every category these stores sell in.</p>
                </div>
                <a href="{{ route('customer.categories') }}" wire:navigate>Explore categories &#8599;</a>
            </div>
        @endif
    </section>
</main>

@push('styles')
    <style>
        /* Page CSS for /stores. Scoped to #storeDirectory so nine pages'
           styles cannot collide; shared primitives are never restated. */
        #storeDirectory .hero{position:relative;display:flex;align-items:center;min-height:315px;padding:48px 52px;border-radius:30px;overflow:hidden;color:var(--white);background:radial-gradient(circle at 80% 0%,#7657C5 0,transparent 32%),linear-gradient(112deg,var(--navy) 0%,#2C1D73 65%,#4A2695 100%);box-shadow:0 24px 55px rgba(33,25,91,.18)}
        #storeDirectory .hero:after{content:"";position:absolute;width:380px;height:380px;right:8%;top:-100px;border:1px solid rgba(255,255,255,.15);border-radius:50%;box-shadow:0 0 0 42px rgba(255,255,255,.03),0 0 0 82px rgba(255,255,255,.02)}
        #storeDirectory .hero-copy{position:relative;z-index:2;max-width:620px}
        #storeDirectory .eyebrow{font-size:11px;font-weight:800;letter-spacing:1.8px;color:#FFB14D}
        #storeDirectory .hero h1{font-family:var(--font-display);font-size:clamp(34px,4.3vw,52px);line-height:1.05;letter-spacing:-2px;margin:13px 0}
        #storeDirectory .hero p{font-size:15px;line-height:1.7;color:#D8D9EB;max-width:540px;margin:0 0 22px}
        #storeDirectory .herofield{position:relative;z-index:3;max-width:540px;margin:0}
        #storeDirectory .herosearch{display:flex;align-items:center;gap:10px;background:var(--white);padding:7px;border-radius:16px;box-shadow:0 12px 28px rgba(8,13,48,.25)}
        #storeDirectory .herosearch input{flex:1;min-width:0;height:44px;border:0;outline:0;background:transparent;padding:0 12px;font-size:14px;color:var(--ink)}
        #storeDirectory .herohint{font-size:12px;font-weight:700;color:var(--purple);padding-right:10px}
        #storeDirectory .hero-art{position:absolute;right:6%;bottom:0;z-index:1;width:350px;height:250px;transform:rotate(1.5deg)}
        #storeDirectory .hero-art img{width:100%;height:100%;object-fit:cover;border:5px solid rgba(255,255,255,.19);border-radius:23px 23px 0 0;box-shadow:0 18px 40px rgba(9,13,48,.27)}

        #storeDirectory .categories{display:flex;gap:11px;overflow:auto;padding:2px 1px 12px}
        #storeDirectory .cat{flex:0 0 auto;display:flex;align-items:center;gap:9px;padding:14px 19px;border:1px solid var(--line);border-radius:16px;background:var(--white);color:var(--muted);font-size:13px;font-weight:700;box-shadow:var(--shadow-sm);transition:.2s}
        #storeDirectory .cat span{display:grid;place-items:center;width:35px;height:35px;border-radius:12px;background:var(--purple-soft);font-size:16px}
        #storeDirectory .cat:hover,#storeDirectory .cat.active{border-color:var(--purple2);background:var(--purple-soft);color:var(--purple);transform:translateY(-2px)}

        #storeDirectory .layout{display:grid;grid-template-columns:260px minmax(0,1fr);gap:24px;align-items:start}
        #storeDirectory .sidebar{position:sticky;top:105px;padding:22px;border:1px solid var(--line);border-radius:var(--radius);background:var(--white);box-shadow:var(--shadow-sm)}
        #storeDirectory .sidebar h3{font-family:var(--font-display);font-size:16px;color:var(--navy);margin:0 0 15px}
        #storeDirectory .filter-group{padding:17px 0;border-top:1px solid var(--line)}
        #storeDirectory .filter-group b{display:block;font-size:12px;color:var(--ink);margin-bottom:11px}
        #storeDirectory .check{display:flex;align-items:center;gap:10px;margin:11px 0;font-size:13px;color:var(--muted)}
        #storeDirectory .check input{width:15px;height:15px;accent-color:var(--purple)}
        #storeDirectory .clear{border:0;background:none;padding:0;color:var(--purple);font-size:12px;font-weight:800}

        #storeDirectory .toolbar{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:19px}
        #storeDirectory .toolbar p{margin:0;font-size:13px;color:var(--muted)}
        #storeDirectory .sortfield{margin:0;min-width:240px}
        #storeDirectory .sortfield select{height:42px;font-size:13px;color:var(--muted)}

        #storeDirectory .stores{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}
        #storeDirectory .store{border:1px solid var(--line);border-radius:23px;background:var(--white);overflow:hidden;box-shadow:var(--shadow-sm);transition:.25s}
        #storeDirectory .store:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
        #storeDirectory .cover{position:relative;height:178px;overflow:hidden;background:var(--bg)}
        #storeDirectory .cover img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
        #storeDirectory .store:hover .cover img{transform:scale(1.04)}
        #storeDirectory .cover-badge{position:absolute;top:12px;left:12px;padding:8px 11px;border-radius:9px;background:var(--white);color:var(--green);font-size:10px;font-weight:800;letter-spacing:.3px}
        #storeDirectory .store-content{padding:18px}
        #storeDirectory .store-heading{display:flex;align-items:flex-start;gap:10px}
        #storeDirectory .storelogo{flex:0 0 40px;width:40px;height:40px;border-radius:11px;object-fit:cover;border:1px solid var(--line);background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-weight:900;font-size:16px}
        #storeDirectory .store-heading h3{font-family:var(--font-display);font-size:16px;letter-spacing:-.35px;color:var(--navy);margin:1px 0 5px}
        #storeDirectory .type{font-size:11px;font-weight:800;color:var(--purple)}
        #storeDirectory .statetag{margin-left:auto;padding:6px 9px;border-radius:9px;font-size:11px;font-weight:800;white-space:nowrap}
        #storeDirectory .statetag.open{background:rgba(22,134,91,.08);color:var(--green)}
        #storeDirectory .statetag.shut{background:var(--bg);color:var(--muted)}
        #storeDirectory .meta{display:flex;gap:13px;flex-wrap:wrap;margin:14px 0 0;padding-bottom:15px;border-bottom:1px solid var(--line);font-size:11px;color:var(--muted)}
        #storeDirectory .moneyline{display:flex;gap:14px;flex-wrap:wrap;padding-top:13px;font-size:12px;color:var(--muted)}
        #storeDirectory .moneyline b{color:var(--navy)}
        #storeDirectory .freefee{color:var(--green)}
        #storeDirectory .store-actions{display:flex;gap:9px;margin-top:15px}
        #storeDirectory .view{flex:1;text-align:center;padding:12px;border-radius:12px;background:var(--purple);color:var(--white);font-size:12px;font-weight:800;transition:.2s}
        #storeDirectory .view:hover{background:var(--purple2);transform:translateY(-1px)}
        #storeDirectory .direction{padding:11px 13px;border:1px solid var(--line);border-radius:12px;color:var(--purple);font-size:12px;font-weight:800}
        #storeDirectory .direction:hover{background:var(--purple-soft)}

        #storeDirectory .empty{padding:45px;text-align:center;border:1px dashed var(--line);border-radius:var(--radius-md);background:var(--white);color:var(--muted);font-size:13px}
        #storeDirectory .empty b{display:block;color:var(--navy);margin-bottom:7px}

        #storeDirectory .pager{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:22px}
        #storeDirectory .pagebtn{padding:11px 16px;border:1px solid var(--line);border-radius:12px;background:var(--white);color:var(--purple);font-size:12px;font-weight:800}
        #storeDirectory .pagebtn[disabled]{opacity:.5;cursor:not-allowed;color:var(--muted)}
        #storeDirectory .pagecount{font-size:12px;color:var(--muted)}

        #storeDirectory .trust{display:flex;align-items:center;justify-content:space-between;gap:18px;margin:28px 0 0;padding:25px 28px;border-radius:var(--radius);background:linear-gradient(100deg,var(--purple-soft),var(--orange-soft));box-shadow:var(--shadow-sm)}
        #storeDirectory .trust h3{font-family:var(--font-display);font-size:20px;color:var(--navy);margin:0 0 5px}
        #storeDirectory .trust p{margin:0;font-size:13px;color:var(--muted)}
        #storeDirectory .trust a{padding:14px 18px;border-radius:12px;background:var(--orange);color:var(--white);font-size:12px;font-weight:800;white-space:nowrap}

        @media(max-width:950px){
            #storeDirectory .layout{grid-template-columns:225px minmax(0,1fr)}
            #storeDirectory .hero-copy{max-width:62%}
            #storeDirectory .hero-art{width:280px}
            #storeDirectory .stores{grid-template-columns:1fr}
        }
        @media(max-width:760px){
            #storeDirectory .hero{min-height:280px;padding:30px 23px;border-radius:var(--radius)}
            #storeDirectory .hero-copy{max-width:100%}
            #storeDirectory .hero h1{font-size:34px}
            #storeDirectory .hero-art{right:-55px;width:220px;height:175px;opacity:.17}
            #storeDirectory .layout{grid-template-columns:1fr;gap:15px}
            #storeDirectory .sidebar{position:static;padding:17px}
            #storeDirectory .sidebar .filter-group{display:inline-block;vertical-align:top;width:49%;padding:12px 4px}
            #storeDirectory .trust{flex-direction:column;align-items:flex-start}
            #storeDirectory .pager{justify-content:center}
        }
    </style>
@endpush
