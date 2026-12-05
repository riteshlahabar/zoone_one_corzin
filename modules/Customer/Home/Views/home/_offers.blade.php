{{--
    The offers strip, exactly as the design has it.

    PLACEHOLDER SECTION. There is no promotions domain in this phase — no
    offers table, no discount Action, no offers screen — so nothing here is
    wired to data and nothing was invented to wire it to. The three links call
    the shell's notify(), the same way the header's location picker and search
    box do. When promotions are built, this partial is where they land.
--}}
@push('styles')
    <style>
        .offergrid{display:grid;grid-template-columns:1.25fr 1fr 1fr;gap:15px}
        .offer{min-height:190px;border-radius:21px;padding:23px;position:relative;overflow:hidden}
        .offer:first-child{background:linear-gradient(120deg,#E9E5FB,#F6F3FF)}
        .offer:nth-child(2){background:linear-gradient(120deg,#FFF0DF,#FFF8F0)}
        .offer:nth-child(3){background:linear-gradient(120deg,#E9EDF9,#F6F8FF)}
        .offer .label{font-size:11px;font-weight:800;letter-spacing:.6px;color:var(--purple);background:rgba(255,255,255,.88);padding:6px 9px;border-radius:20px}
        .offer h3{font-family:var(--font-display);font-size:20px;line-height:1.2;max-width:205px;margin:14px 0 7px;color:var(--navy)}
        .offer p{font-size:12px;color:var(--muted);max-width:210px;line-height:1.6}
        .offer button{border:0;background:none;padding:0;font-size:12px;color:var(--purple);font-weight:800}
        .offer .art{position:absolute;right:14px;bottom:0;font-size:70px;filter:drop-shadow(0 10px 10px rgba(17,27,80,.10))}
        .offer-disclaimer{font-size:11px;color:var(--muted);margin:16px 0 0}
        @media(max-width:760px){
            .offergrid{grid-template-columns:1fr}
            .offer{min-height:160px}
        }
    </style>
@endpush

<section class="softsection" id="offers">
    <div class="wrap">
        <div class="sectionhead">
            <div>
                <div class="kicker">GOOD THINGS, CLOSER TO YOU</div>
                <h2>Offers around you</h2>
                <p>Discover promotions from businesses in your selected area.</p>
            </div>
        </div>

        <div class="offergrid">
            <div class="offer">
                <span class="label">LOCAL PICKS</span>
                <h3>Find your next<br>favourite deal.</h3>
                <p>Fresh offers from neighbourhood businesses.</p>
                <button type="button" onclick="notify('Offers are not connected yet.')">Explore local offers
                    &rarr;</button>
                <span class="art" aria-hidden="true">&#127991;</span>
            </div>
            <div class="offer">
                <span class="label">FOOD &amp; DINING</span>
                <h3>A little treat<br>around the corner.</h3>
                <p>Discover dining deals close to you.</p>
                <button type="button" onclick="notify('Offers are not connected yet.')">Find food offers
                    &rarr;</button>
                <span class="art" aria-hidden="true">&#127869;</span>
            </div>
            <div class="offer">
                <span class="label">SERVICES</span>
                <h3>Make time<br>for yourself.</h3>
                <p>Special offers on services nearby.</p>
                <button type="button" onclick="notify('Offers are not connected yet.')">View service deals
                    &rarr;</button>
                <span class="art" aria-hidden="true">&#10024;</span>
            </div>
        </div>

        <p class="offer-disclaimer">Illustrative offer tiles for design preview; promotions are not connected in
            this phase.</p>
    </div>
</section>
