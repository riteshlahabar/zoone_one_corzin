{{--
    Community stories, exactly as the design has it.

    PLACEHOLDER SECTION. There is no reviews or ratings table in this phase.
    The design's own disclaimer is kept verbatim rather than dressing demo
    copy up as verified feedback. `.stars` comes from the shell; only its
    position inside the card is set here.
--}}
@push('styles')
    <style>
        .testimonials{background:radial-gradient(ellipse at 5% 5%,rgba(64,33,143,.07),transparent 38%),var(--bg);padding:75px 0}
        .testimonial-rating{color:var(--orange-ink);font-size:18px;white-space:nowrap}
        .testimonial-rating small{display:block;color:var(--muted);font-size:11px;text-align:right}
        .testimonial-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
        .testimonial-card{background:var(--white);border:1px solid var(--line);border-radius:21px;padding:25px;box-shadow:var(--shadow-sm)}
        .quote-mark{font-family:Georgia,'Times New Roman',serif;font-size:55px;line-height:.8;color:var(--orange)}
        .testimonial-card>p{font-size:15px;line-height:1.8;color:var(--muted);min-height:110px;margin:12px 0 22px}
        .testimonial-person{display:flex;align-items:center;gap:11px;border-top:1px solid var(--line);padding-top:16px}
        .testimonial-person .stars{margin-left:auto;font-size:13px;letter-spacing:1px}
        .avatar{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;font-size:13px;font-weight:800;color:var(--purple);background:var(--purple-soft)}
        .avatar-two{background:var(--orange-soft);color:var(--orange-ink)}
        .avatar-three{background:rgba(22,134,91,.12);color:var(--green)}
        .testimonial-person b{display:block;font-size:13px}
        .testimonial-person small{display:block;color:var(--muted);font-size:11px;margin-top:3px}
        .testimonial-disclaimer{font-size:11px;color:var(--muted);margin:16px 0 0}
        @media(max-width:1050px){.testimonial-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:760px){
            .testimonials{padding:52px 0}
            .testimonial-grid{grid-template-columns:1fr}
            .testimonial-card{padding:20px}
            .testimonial-card>p{font-size:14px;min-height:0}
            .testimonial-rating{display:none}
        }
    </style>
@endpush

<section class="testimonials">
    <div class="wrap">
        <div class="sectionhead">
            <div>
                <div class="kicker">THE NEIGHBOURHOOD LOVES IT</div>
                <h2>Good experiences, shared</h2>
                <p>See how people are discovering more with ZOONE ONE.</p>
            </div>
            <span class="testimonial-rating">&#9733;&#9733;&#9733;&#9733;&#9733;
                <small>Community stories</small></span>
        </div>

        <div class="testimonial-grid">
            <article class="testimonial-card">
                <div class="quote-mark" aria-hidden="true">&ldquo;</div>
                <p>&ldquo;I can discover local stores and compare options without jumping between different apps.
                    It makes exploring my neighbourhood easier.&rdquo;</p>
                <div class="testimonial-person">
                    <span class="avatar avatar-one">AS</span>
                    <div><b>Aditi S.</b><small>Customer &middot; Shopping</small></div>
                    <span class="stars">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                </div>
            </article>

            <article class="testimonial-card">
                <div class="quote-mark" aria-hidden="true">&ldquo;</div>
                <p>&ldquo;Finding nearby stores is simple. I can check the details, explore what they stock and
                    decide what works best for me.&rdquo;</p>
                <div class="testimonial-person">
                    <span class="avatar avatar-two">RK</span>
                    <div><b>Rahul K.</b><small>Customer &middot; Local discovery</small></div>
                    <span class="stars">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                </div>
            </article>

            <article class="testimonial-card">
                <div class="quote-mark" aria-hidden="true">&ldquo;</div>
                <p>&ldquo;It is great to have local businesses, useful places and offers brought together in one
                    convenient experience.&rdquo;</p>
                <div class="testimonial-person">
                    <span class="avatar avatar-three">PM</span>
                    <div><b>Priya M.</b><small>Customer &middot; Local discovery</small></div>
                    <span class="stars">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                </div>
            </article>
        </div>

        <p class="testimonial-disclaimer">Illustrative testimonials for design preview; replace with verified
            customer feedback before launch.</p>
    </div>
</section>
