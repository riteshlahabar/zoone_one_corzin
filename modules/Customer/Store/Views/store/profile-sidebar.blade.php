{{--
    The store profile's right rail, from the <aside class="sidecols"> of
    `zoone_one_vendor_store_profile.html`.

    Three panels survive the data: the trading window, the address with a
    directions link, and the store's business contact. The design's static
    seven-day table is collapsed to the one window the sellers table records
    (`opens_at`/`closes_at`) rather than inventing a per-day schedule, and the
    map preview tile stays a non-interactive placeholder because no mapping
    service is wired into this phase.

    Nothing from KYC, commission or payouts is available on this model: the
    repository does not even select those columns.

    Expects: $store, $reach
--}}
<aside class="sidecols">
    <div class="sidepanel">
        <h3>Opening hours</h3>
        <table class="hours">
            <tbody>
                <tr class="today">
                    <td>Every day</td>
                    <td>{{ substr((string) $store->opens_at, 0, 5) }} &ndash;
                        {{ substr((string) $store->closes_at, 0, 5) }}</td>
                </tr>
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
                href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($store->lat.','.$store->lng) }}">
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
            <span>Delivers within {{ rtrim(rtrim((string) $store->zone_radius_km, '0'), '.') }} km</span>
        </div>
    </div>

    @if ($reach !== null)
        <div class="sidepanel">
            <h3>Your address</h3>
            <div class="reachline {{ $reach['serviceable'] ? 'yes' : 'no' }}">
                {{ $reach['serviceable']
                    ? 'This store delivers to “'.$reach['label'].'”.'
                    : 'This store does not deliver to “'.$reach['label'].'” yet.' }}
            </div>
            @if ($reach['distance'] !== null)
                <div class="address">About {{ $reach['distance'] }} from that address.</div>
            @endif
        </div>
    @endif
</aside>
