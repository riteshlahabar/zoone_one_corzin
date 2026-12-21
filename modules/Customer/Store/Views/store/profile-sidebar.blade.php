{{--
    The store profile's right rail, from the <aside class="sidecols"> of
    `zoone_one_vendor_store_profile.html`.

    Three panels survive the data: the design's seven-day hours table (from
    seller_weekly_hours, today highlighted, IST) plus the next holiday, the
    address with a directions link, and the store's business contact. The
    map preview tile stays a non-interactive placeholder because no mapping
    service is wired into this phase.

    Nothing from KYC, commission or payouts is available on this model: the
    repository does not even select those columns.

    Expects: $store, $reach, $delivers
--}}
<aside class="sidecols">
    <div class="sidepanel">
        <h3>Opening hours</h3>
        <table class="hours">
            <tbody>
                @foreach ($store->tradingHours()->week() as $row)
                    <tr @class(['today' => $row['today']])>
                        <td>{{ $row['day'] }}</td>
                        <td>{{ $row['label'] }}</td>
                    </tr>
                @endforeach
                @if ($store->tradingHours()->nextHolidayLabel() !== null)
                    <tr>
                        <td>Next holiday</td>
                        <td>{{ $store->tradingHours()->nextHolidayLabel() }}</td>
                    </tr>
                @endif
                <tr>
                    <td>Right now</td>
                    <td>{{ $store->isOpenNow() ? 'Open' : 'Closed' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="sidepanel">
        <h3>Visit this store</h3>
        <div class="address">
            {{ $store->address_line }}, {{ $store->city }}, {{ $store->state }} {{ $store->pincode }}
        </div>
        <div class="mapbox" aria-hidden="true">&#8982; Store location</div>
        <div class="side-cta">
            <a class="btn primary" target="_blank" rel="noopener noreferrer"
                href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($store->mapQuery()) }}">
                Get directions &#8599;
            </a>
        </div>
    </div>

    <div class="sidepanel">
        <h3>Store contact</h3>
        <div class="contactline">
            <i aria-hidden="true">&#9742;</i><span>{{ $store->phone }}</span>
        </div>
        @if (filled($store->email))
            <div class="contactline">
                <i aria-hidden="true">&#9993;</i><span>{{ $store->email }}</span>
            </div>
        @endif
        <div class="contactline">
            <i aria-hidden="true">&#9635;</i>
            <span>{{ $delivers ? 'Delivers to' : 'Serves' }} {{ app(\App\Support\CoverageSummary::class)->for($store) }}</span>
        </div>
    </div>

    @if ($reach !== null)
        <div class="sidepanel">
            <h3>Your address</h3>
            <div class="reachline {{ $reach['serviceable'] ? 'yes' : 'no' }}">
                {{ $reach['serviceable']
                    ? 'This store '.($delivers ? 'delivers to' : 'serves').' “'.$reach['label'].'”.'
                    : 'This store does not '.($delivers ? 'deliver to' : 'serve').' “'.$reach['label'].'” yet.' }}
            </div>
            @if ($reach['distance'] !== null)
                <div class="address">About {{ $reach['distance'] }} from that address.</div>
            @endif
        </div>
    @endif
</aside>
