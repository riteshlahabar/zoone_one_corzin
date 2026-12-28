{{--
    Account → Help & Support. Content from the <main> of
    `zoone_one_customer_help_support.html`. FAQ answers describe this
    storefront only; a link appears only when its route exists.
    Expects: $customer, $contact
--}}
<main id="account-help" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp;
            <a href="{{ route('customer.account.dashboard') }}">My Account</a> &nbsp;/&nbsp; <b>Help &amp; Support</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>Help &amp; Support</h1>
                        <p>Find answers, get help with an order, or contact our support team.</p>
                    </div>
                </div>

                <div class="accounthero">
                    <div>
                        <div class="kicker">{{ \App\Support\BusinessName::current() }} CUSTOMER CARE</div>
                        <h2>How can we help you today?</h2>
                        <p>Browse common questions below, or reach our team using the details on this page.</p>
                    </div>
                </div>

                <div class="hp-quick">
                    @if (Route::has('customer.orders'))
                        <a class="panel" href="{{ route('customer.orders') }}">
                            <i aria-hidden="true">&#9636;</i><strong>Order support</strong><small>Track, view or cancel an order</small>
                        </a>
                    @endif
                    @if (Route::has('customer.account.addresses'))
                        <a class="panel" href="{{ route('customer.account.addresses') }}">
                            <i aria-hidden="true">&#8982;</i><strong>Delivery addresses</strong><small>Add or change where orders go</small>
                        </a>
                    @endif
                    @if (Route::has('customer.account.security'))
                        <a class="panel" href="{{ route('customer.account.security') }}">
                            <i aria-hidden="true">&#9670;</i><strong>Account &amp; security</strong><small>Password and signed-in devices</small>
                        </a>
                    @endif
                </div>

                <div class="hp-grid">
                    <div class="panel">
                        <div class="panelhead"><h2>Frequently asked questions</h2></div>
                        <details class="hp-faq">
                            <summary>How can I track my order?</summary>
                            <p>Open My Orders and choose the order. Its page shows the live status, and Track order follows each step. A basket with items from two stores becomes two orders, each with its own status.</p>
                        </details>
                        <details class="hp-faq">
                            <summary>Can I cancel an order?</summary>
                            <p>Open the order. While it can still be cancelled you will see a Cancel order button; once the store has sent it out for delivery, the button is no longer offered.</p>
                        </details>
                        <details class="hp-faq">
                            <summary>Who delivers my order?</summary>
                            <p>Orders go straight to the store you bought from. The store delivers it, or you pick it up, depending on what the store offers and what you chose at checkout.</p>
                        </details>
                        <details class="hp-faq">
                            <summary>How do I update my address or phone number?</summary>
                            <p>Use My Addresses for delivery locations, and My Profile for your name, email and mobile number.</p>
                        </details>
                        <details class="hp-faq">
                            <summary>How do I save items and stores for later?</summary>
                            <p>Tap “Save to wishlist” on an item, or “Add to favourites” on a store's page. Find them again under Wishlist and Favourite Stores.</p>
                        </details>
                        <details class="hp-faq">
                            <summary>How do I review a store?</summary>
                            <p>After an order is delivered, its items appear under Reviews &amp; Ratings as pending. Choose Write a review, pick a star rating and tell others about it.</p>
                        </details>
                    </div>

                    <div class="panel">
                        <div class="panelhead"><h2>Contact support</h2></div>
                        @if (Route::has('customer.account.support'))
                            <div class="hp-ticket">
                                <p class="sub">Tell us the problem and see our reply here.</p>
                                <a class="btn primary" href="{{ route('customer.account.support') }}">Raise a ticket</a>
                            </div>
                        @endif
                        @if ($contact['email'] !== '')
                            <div class="hp-contact"><i aria-hidden="true">&#9993;</i>
                                <div><strong>Email support</strong><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></div></div>
                        @endif
                        @if ($contact['phone'] !== '')
                            <div class="hp-contact"><i aria-hidden="true">&#9742;</i>
                                <div><strong>Call support</strong><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a></div></div>
                        @endif
                        @if ($contact['hours'] !== '')
                            <div class="hp-contact"><i aria-hidden="true">&#9719;</i>
                                <div><strong>Support hours</strong><span>{{ $contact['hours'] }}</span></div></div>
                        @endif
                        @if ($contact['email'] === '' && $contact['phone'] === '')
                            <p class="sub">For help with an order, contact the store from its page. Its phone number is on the order details too.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

@push('styles')
    <style>
        .hp-quick{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px;margin:16px 0}
        .hp-quick a{display:flex;flex-direction:column;gap:4px}
        .hp-quick i{font-style:normal;font-size:20px;color:var(--purple)}
        .hp-quick strong{color:var(--navy);font-size:14px}
        .hp-quick small{color:var(--muted);font-size:12px}
        .hp-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:15px;align-items:start}
        .hp-faq{border-top:1px solid var(--line);padding:12px 0}
        .hp-faq summary{cursor:pointer;font-weight:700;color:var(--navy);font-size:14px}
        .hp-faq p{font-size:13px;color:var(--muted);line-height:1.65;margin:8px 0 0}
        .hp-ticket{margin-bottom:16px}
        .hp-ticket .btn{width:100%;margin-top:12px}
        .hp-contact{display:flex;gap:11px;padding:11px 0;border-top:1px solid var(--line)}
        .hp-contact i{font-style:normal;color:var(--purple);font-size:18px}
        .hp-contact strong{display:block;color:var(--navy);font-size:13px}
        .hp-contact a,.hp-contact span{font-size:13px;color:var(--muted)}
        /* On a phone the Contact support panel (Raise a ticket) comes before the FAQ. */
        @media (max-width:860px){.hp-quick,.hp-grid{grid-template-columns:1fr}.hp-grid>.panel:last-child{order:-1}}
    </style>
@endpush
