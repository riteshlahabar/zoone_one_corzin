{{--
    customer::order.history — content from zoone_one_customer_my_orders.html.

    Content from inside that file's <main> only; its own header, footer and demo
    navigator are not design. The design's client-side search/sort/filter script
    is gone: every one of those is server-side here, because a page of orders is
    a LIMIT/OFFSET query and not a hidden div.

    A row renders only what historyQuery() and withPhotos() eager-load — the
    store, the status, the totals, a line COUNT and the line photos — so the
    grid is a fixed number of queries however long the page is. Line names live
    on the detail screen.
--}}
<main id="order-history" class="accountpage">
    <div class="wrap">
        <nav class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            @if (Route::has('customer.account.dashboard'))
                <a href="{{ route('customer.account.dashboard') }}">My Account</a> &nbsp;/&nbsp;
            @endif
            <b>My Orders</b>
        </nav>

        @if (session('success'))
            <div class="flash ok" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="flash bad" role="alert">{{ session('error') }}</div>
        @endif

        {{--
            The account sidebar, shared with every other account screen rather
            than a trimmed copy of it. This page used to carry its own with
            five links against the account pages' thirteen, so the menu grew
            and shrank as a customer moved between their own screens.
        --}}
        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => auth()->user()])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>My Orders</h1>
                        <p>View your purchases, follow a delivery and download your order history.</p>
                    </div>
                    <span class="count">{{ $orders->total() }} {{ Str::plural('ORDER', $orders->total()) }}</span>
                </div>

                <div class="filters">
                    <div class="ordersearch">
                        <label for="order-search" class="sr-only">Search your orders</label>
                        <input id="order-search" type="search" wire:model.live.debounce.400ms="search"
                            placeholder="Search by order number or item name…">
                    </div>

                    <label for="order-period" class="sr-only">Period</label>
                    <select id="order-period" wire:model.live="period">
                        @foreach ($periods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <div class="exports">
                        <span class="exportlabel">Export</span>
                        <button type="button" class="btn light" wire:click="export('csv')">CSV</button>
                    </div>
                </div>

                <div class="tabs" role="tablist" aria-label="Order status">
                    @foreach ($tabs as $key => $label)
                        <button type="button" role="tab" class="tab {{ $tab === $key ? 'active' : '' }}"
                            aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                            wire:click="setTab('{{ $key }}')">{{ $label }}</button>
                    @endforeach
                </div>

                {{-- Sortable columns. The list is the TableConfig's own, so the
                     sort bar and the exported file can never disagree. --}}
                <div class="sortbar">
                    <span class="sortlabel">Sort by</span>
                    @foreach ($sorts as $column)
                        <button type="button"
                            class="sortbtn {{ $sortColumn === $column->key ? 'active' : '' }}"
                            aria-sort="{{ $sortColumn === $column->key ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}"
                            wire:click="sortBy('{{ $column->key }}')">
                            {{ $column->label }}
                            @if ($sortColumn === $column->key)
                                <span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                @forelse ($orders as $order)
                    <article class="ordercard">
                        <div class="orderhead">
                            <div>
                                <strong>Order {{ $order->order_number }}</strong>
                                <small>
                                    {{ $order->placed_at ? 'Placed '.\App\Support\IstDate::dateTime($order->placed_at).' IST' : 'Awaiting payment' }}
                                    &middot; {{ $order->lines_count }} {{ Str::plural('item', (int) $order->lines_count) }}
                                    &middot; {{ $order->seller->store_name }}
                                </small>
                            </div>
                            <span class="status {{ $order->status->colour() }}">{{ $order->statusLabel() }}</span>
                        </div>

                        <div class="orderbody">
                            {{-- The first line with a photo, then the store's logo, then its letter. --}}
                            @include('customer::order._thumb', [
                                'photo' => $order->lines->lazy()->map(fn ($line) => \App\Support\ItemPhotoUrl::smallForItem($line->item))->filter()->first() ?? $order->seller->smallLogoUrl(),
                                'name' => $order->seller->store_name,
                            ])
                            <div class="productinfo">
                                <strong>{{ $order->seller->store_name }}</strong>
                                <small>
                                    {{ $order->delivery_type->customerLabel() }}
                                    @if ($order->delivered_at)
                                        <br>Delivered {{ \App\Support\IstDate::dateTime($order->delivered_at) }} IST
                                    @elseif ($order->needsDeliveryAddress() && filled($order->delivery_city))
                                        <br>To {{ $order->delivery_city }} {{ $order->delivery_pincode }}
                                    @endif
                                </small>
                            </div>
                            <div class="orderprice">
                                <strong>{{ $order->grandTotal() }}</strong>
                                <small>Order total</small>
                            </div>
                        </div>

                        <div class="orderfoot">
                            <div class="delivery">
                                Status: <b>{{ $order->statusLabel() }}</b>
                                @if ((int) $order->refunded_paise > 0)
                                    &middot; {{ \App\Support\Money::fromPaise((int) $order->refunded_paise) }} refunded
                                @endif
                            </div>
                            <div class="actions">
                                <a class="btn light" href="{{ route('customer.order', ['id' => $order->id]) }}">View details</a>
                                @include('customer::engagement.rate-button', ['checklist' => \App\Support\Review\ReviewChecklist::of($order), 'class' => 'btn light'])
                                @if ($order->canBePaidNow())
                                    {{-- Requirement 7.1: finish the payment within 30 minutes. --}}
                                    <a class="btn primary" href="{{ route('customer.pay', ['reference' => $order->checkout_reference]) }}" data-pay-link>Pay now</a>
                                @else
                                    <a class="btn primary" href="{{ route('customer.order.tracking', ['id' => $order->id]) }}">Track order</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="empty">
                        <strong>No matching orders</strong>
                        <p>
                            @if ($search !== '' || $tab !== 'all' || $period !== 'all')
                                Try clearing the search or choosing another tab.
                            @else
                                You have not placed an order yet. Everything you buy will appear here.
                            @endif
                        </p>
                        <a class="btn primary" href="{{ route('customer.home') }}">Start shopping</a>
                    </div>
                @endforelse

                @include('customer::order._pagination')
            </div>
        </div>
    </div>
</main>

@push('styles')
    <style>

        .flash{border-radius:12px;padding:13px 15px;font-size:11px;font-weight:700;margin-bottom:16px}
        .flash.ok{background:rgba(22,134,91,.10);color:var(--green)}
        .flash.bad{background:rgba(214,75,75,.10);color:var(--red)}


        /* --- Heading, filters, tabs, sort bar ------------------------------ */
        .count{font-size:10px;color:var(--purple);font-weight:800;background:var(--purple-soft);border-radius:20px;padding:8px 11px;white-space:nowrap}
        .filters{background:var(--white);border:1px solid var(--line);border-radius:14px;padding:14px;margin-bottom:15px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        .ordersearch{flex:1;min-width:200px}
        .ordersearch input,.filters select{border:1px solid var(--line);border-radius:9px;padding:10px 12px;font-size:11px;color:var(--ink);background:var(--white);outline:0}
        .ordersearch input{width:100%}
        .ordersearch input:focus,.filters select:focus{border-color:#9D8AD8;box-shadow:0 0 0 4px rgba(64,33,143,.08)}
        .exports{display:flex;align-items:center;gap:6px}
        .exportlabel{font-size:10px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.6px}
        .exports .btn{padding:9px 12px;font-size:11px}
        .tabs{display:flex;gap:6px;margin-bottom:12px;overflow-x:auto}
        .tab{white-space:nowrap;border:1px solid var(--line);border-radius:20px;background:var(--white);color:var(--muted);padding:9px 14px;font-size:11px;font-weight:800}
        .tab.active{background:var(--purple);border-color:var(--purple);color:var(--white)}
        .sortbar{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:15px}
        .sortlabel{font-size:10px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.6px}
        .sortbtn{border:1px solid var(--line);background:var(--white);color:var(--muted);border-radius:9px;padding:8px 11px;font-size:11px;font-weight:700}
        .sortbtn.active{border-color:var(--purple);color:var(--purple);background:var(--purple-soft)}

        /* --- Order cards ---------------------------------------------------- */
        .ordercard{background:var(--white);border:1px solid var(--line);border-radius:15px;padding:17px 18px;margin-bottom:13px;box-shadow:var(--shadow-sm)}
        .orderhead{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;padding-bottom:13px;border-bottom:1px solid var(--line)}
        .orderhead strong{font-size:11px;color:var(--navy);display:block}
        .orderhead small{font-size:10px;color:var(--muted);display:block;margin-top:5px}
        .status{font-size:10px;font-weight:800;padding:6px 10px;border-radius:20px;white-space:nowrap;background:var(--surface);color:var(--muted)}
        .status.success{background:rgba(22,134,91,.10);color:var(--green)}
        .status.info,.status.primary{background:var(--purple-soft);color:var(--purple)}
        .status.warning{background:var(--orange-soft);color:var(--amber)}
        .status.danger{background:rgba(214,75,75,.10);color:var(--red)}
        .orderbody{display:flex;gap:13px;align-items:center;padding:14px 0}
        .thumb{height:65px;width:65px;border-radius:10px;flex:none;display:grid;place-items:center;background:linear-gradient(135deg,var(--orange-soft),var(--purple-soft));color:var(--purple);font-family:var(--font-display);font-size:20px;font-weight:800}
        .productinfo{flex:1;min-width:0}
        .productinfo strong{font-size:11px;color:var(--navy);display:block}
        .productinfo small{font-size:10px;color:var(--muted);display:block;margin-top:5px;line-height:1.5}
        .orderprice{text-align:right}
        .orderprice strong{font-family:var(--font-display);font-size:15px;color:var(--navy);display:block}
        .orderprice small{font-size:10px;color:var(--muted);display:block;margin-top:5px}
        .orderfoot{display:flex;justify-content:space-between;align-items:center;gap:10px;border-top:1px solid var(--line);padding-top:12px}
        .delivery{font-size:10px;color:var(--muted)}
        .delivery b{color:var(--navy)}
        .actions{display:flex;gap:7px;flex-wrap:wrap}
        .actions .btn{padding:9px 13px;font-size:11px}

        /* --- Empty state and pager ------------------------------------------ */
        .empty{background:var(--white);border:1px dashed var(--line);border-radius:15px;text-align:center;padding:42px 20px}
        .empty strong{font-size:14px;color:var(--navy);display:block;margin-bottom:7px}
        .empty p{font-size:11px;color:var(--muted);margin:0 0 16px}
        .pager{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:18px;flex-wrap:wrap}
        .pagecount{font-size:11px;color:var(--muted);font-weight:700}

        @media (max-width:860px){
        }

        @media (max-width:560px){
            .orderbody{align-items:flex-start;flex-wrap:wrap}
            .orderprice{width:100%;text-align:left}
            .orderfoot{align-items:flex-start;flex-direction:column}
            .actions{width:100%}
            .actions .btn{flex:1}
            .pager{justify-content:center}
        }
    </style>
@endpush
