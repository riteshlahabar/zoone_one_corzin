{{--
    The services strip, exactly as the design has it.

    PLACEHOLDER SECTION. Service booking is not in this phase: there is no
    service, provider, slot or booking table, and no booking screen in the
    storefront's sixteen. So the three cards are the design's own illustrative
    content, their links call the shell's notify(), and the design's wishlist
    buttons are dropped rather than faked — the same decision the shell made
    for the header's wishlist icon.
--}}
@push('styles')
    <style>
        .servicegrid-modern{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
        .service-modern{background:var(--white);border:1px solid var(--line);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow-sm);transition:.25s}
        .service-modern:hover{transform:translateY(-5px);box-shadow:var(--shadow)}
        .service-photo{height:220px;position:relative;overflow:hidden;background:var(--surface)}
        .service-photo img{width:100%;height:100%;object-fit:cover;transition:transform .45s}
        .service-modern:hover .service-photo img{transform:scale(1.05)}
        .service-tag{position:absolute;left:14px;top:14px;background:var(--white);border-radius:30px;padding:8px 11px;color:var(--purple);font-size:10px;font-weight:800;letter-spacing:.4px}
        .service-info{padding:19px}
        .service-meta{display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:10px;color:var(--purple);font-weight:800;letter-spacing:.45px}
        .service-info h3{font-family:var(--font-display);font-size:26px;margin:10px 0 7px}
        .service-info p{font-size:14px;line-height:1.65;color:var(--muted);min-height:46px;margin:0}
        .service-bottom{display:flex;justify-content:space-between;align-items:center;gap:10px;border-top:1px solid var(--line);padding-top:14px;margin-top:15px}
        .service-bottom small{font-size:11px;color:var(--muted)}
        .service-bottom button{border:0;background:none;padding:0;font-size:12px;color:var(--purple);font-weight:800;white-space:nowrap}
        .service-disclaimer{font-size:11px;color:var(--muted);margin:16px 0 0}
        @media(max-width:1050px){.servicegrid-modern{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:760px){
            .servicegrid-modern{grid-template-columns:1fr}
            .service-photo{height:205px}
            .service-info h3{font-size:21px}
        }
    </style>
@endpush

<section class="softsection" id="services">
    <div class="wrap">
        <div class="sectionhead">
            <div>
                <div class="kicker">TRUSTED HELP, CLOSE BY</div>
                <h2>Services near you</h2>
                <p>Find local professionals and book a time that works for you.</p>
            </div>
        </div>

        <div class="servicegrid servicegrid-modern">
            <article class="service-modern">
                <div class="service-photo">
                    <img src="https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=800&q=85"
                        alt="Salon and beauty services" loading="lazy">
                    <span class="service-tag">POPULAR NEAR YOU</span>
                </div>
                <div class="service-info">
                    <div class="service-meta"><span>BEAUTY &amp; PERSONAL CARE</span></div>
                    <h3>Salon &amp; Beauty</h3>
                    <p>Hair styling, skincare, grooming and wellness treatments.</p>
                    <div class="service-bottom">
                        <small>&#9673; Local professionals</small>
                        <button type="button" onclick="notify('Service booking is not connected yet.')">Explore
                            services &#8599;</button>
                    </div>
                </div>
            </article>

            <article class="service-modern">
                <div class="service-photo">
                    <img src="https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=800&q=85"
                        alt="Home repair professional" loading="lazy">
                    <span class="service-tag">BOOK A PROFESSIONAL</span>
                </div>
                <div class="service-info">
                    <div class="service-meta"><span>HOME SERVICES</span></div>
                    <h3>Home Repair &amp; Care</h3>
                    <p>Trusted help for plumbing, electrical work and home cleaning.</p>
                    <div class="service-bottom">
                        <small>&#9673; Verified providers</small>
                        <button type="button" onclick="notify('Service booking is not connected yet.')">Explore
                            services &#8599;</button>
                    </div>
                </div>
            </article>

            <article class="service-modern">
                <div class="service-photo">
                    <img src="https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?auto=format&fit=crop&w=800&q=85"
                        alt="Automobile service garage" loading="lazy">
                    <span class="service-tag">LOCAL EXPERTS</span>
                </div>
                <div class="service-info">
                    <div class="service-meta"><span>AUTOMOTIVE</span></div>
                    <h3>Vehicle Care</h3>
                    <p>Discover garages, vehicle maintenance and repair specialists.</p>
                    <div class="service-bottom">
                        <small>&#9673; Nearby workshops</small>
                        <button type="button" onclick="notify('Service booking is not connected yet.')">Explore
                            services &#8599;</button>
                    </div>
                </div>
            </article>
        </div>

        <p class="service-disclaimer">Illustrative service cards for design preview; service booking is not
            connected in this phase.</p>
    </div>
</section>
