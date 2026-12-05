{{--
    The nearby explorer, exactly as the design has it.

    PLACEHOLDER SECTION. There is no places domain and no nearby screen in
    this phase, and App\Serviceability\ServiceabilityChecker answers a
    different question — whether one store delivers to one saved address of a
    signed-in customer — so it cannot drive a guest's map. Nothing was
    invented: the map stays the design's own labelled Google Maps reference
    and the five rows call the shell's notify().
--}}
@push('styles')
    <style>
        .nearby{background:var(--bg)}
        .neargrid{display:grid;grid-template-columns:1.05fr .95fr;gap:18px}
        .mapvisual{min-height:410px;border-radius:var(--radius);overflow:hidden;position:relative;background:var(--surface);box-shadow:var(--shadow-sm)}
        .map-reference iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
        .map-reference-label{position:absolute;z-index:2;top:15px;left:15px;background:var(--white);padding:10px 14px;border-radius:12px;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;gap:3px}
        .map-reference-label span{font-size:9px;letter-spacing:1px;color:var(--orange-ink);font-weight:800}
        .map-reference-label b{font-size:14px}
        .map-reference-note{position:absolute;z-index:2;bottom:0;left:0;right:0;padding:11px 14px;background:rgba(255,255,255,.94);font-size:11px;color:var(--muted)}
        .placelist{display:grid;gap:10px}
        .place{background:var(--white);border:1px solid var(--line);border-radius:17px;padding:16px;display:flex;align-items:center;gap:14px}
        .placeicon{width:49px;height:49px;border-radius:13px;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-size:23px;flex:none}
        .place h3{font-size:14px;margin:0 0 4px}
        .place p{font-size:12px;color:var(--muted);margin:0}
        .place button{margin-left:auto;border:0;background:none;padding:0;color:var(--purple);font-size:12px;font-weight:800;white-space:nowrap}
        @media(max-width:760px){
            .neargrid{grid-template-columns:1fr}
            .mapvisual{min-height:280px}
            .place{padding:12px}
            .place h3{font-size:13px}
            .place p{font-size:11px}
        }
    </style>
@endpush

<section class="nearby" id="nearby">
    <div class="wrap">
        <div class="sectionhead">
            <div>
                <div class="kicker">EXPLORE YOUR SURROUNDINGS</div>
                <h2>Useful places, just around the corner</h2>
                <p>Find essential places around your current or selected location.</p>
            </div>
        </div>

        <div class="neargrid">
            <div class="mapvisual map-reference">
                <div class="map-reference-label"><span>MAP PREVIEW</span><b>Nearby places</b></div>
                <iframe title="Google Maps nearby places reference"
                    src="https://www.google.com/maps?q=petrol%20pumps%20hospitals%20hotels%20restaurants&output=embed"
                    loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                <div class="map-reference-note">Illustrative Google Maps reference &middot; live location is not
                    connected in this phase</div>
            </div>

            <div class="placelist">
                <div class="place">
                    <span class="placeicon" aria-hidden="true">&#9981;</span>
                    <div>
                        <h3>Petrol Pumps</h3>
                        <p>Fuel stations and nearby facilities</p>
                    </div>
                    <button type="button" onclick="notify('Nearby places are not connected yet.')">Explore
                        &rarr;</button>
                </div>
                <div class="place">
                    <span class="placeicon" aria-hidden="true">&#9961;</span>
                    <div>
                        <h3>Hospitals &amp; Clinics</h3>
                        <p>Healthcare facilities around you</p>
                    </div>
                    <button type="button" onclick="notify('Nearby places are not connected yet.')">Explore
                        &rarr;</button>
                </div>
                <div class="place">
                    <span class="placeicon" aria-hidden="true">&#9971;</span>
                    <div>
                        <h3>Hotels &amp; Stays</h3>
                        <p>Accommodation and hospitality</p>
                    </div>
                    <button type="button" onclick="notify('Nearby places are not connected yet.')">Explore
                        &rarr;</button>
                </div>
                <div class="place">
                    <span class="placeicon" aria-hidden="true">&#9962;</span>
                    <div>
                        <h3>Restaurants</h3>
                        <p>Food and dining around you</p>
                    </div>
                    <button type="button" onclick="notify('Nearby places are not connected yet.')">Explore
                        &rarr;</button>
                </div>
                <div class="place">
                    <span class="placeicon" aria-hidden="true">&#9889;</span>
                    <div>
                        <h3>Toll Plazas &amp; EV Charging</h3>
                        <p>Travel and route facilities</p>
                    </div>
                    <button type="button" onclick="notify('Nearby places are not connected yet.')">Explore
                        &rarr;</button>
                </div>
            </div>
        </div>
    </div>
</section>
