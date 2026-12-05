{{--
    The three-slide brand banner from the canonical design page.

    Copy is the design's. The calls to action are retargeted at routes that
    exist: services and the nearby explorer are not screens in this phase, so
    those slides send a visitor to the category directory and the store
    directory rather than to a dead link.
--}}
@push('styles')
    <style>
        .hero-carousel{padding:0;background:var(--bg);position:relative;overflow:hidden}
        .hero-slides{position:relative;min-height:520px}
        .hero-slide{position:absolute;inset:0;opacity:0;visibility:hidden;transform:translateX(22px);transition:opacity .65s ease,transform .65s ease,visibility .65s;background:radial-gradient(ellipse at 85% 15%,rgba(245,130,0,.11),transparent 34%),linear-gradient(110deg,#F7F7FF 0%,#F3F1FC 58%,#FFF7EE 100%)}
        .hero-slide.active{position:relative;opacity:1;visibility:visible;transform:translateX(0)}
        .hero-slide-inner{min-height:520px;display:grid;grid-template-columns:1.02fr .98fr;align-items:center;gap:38px;padding-top:40px;padding-bottom:30px}
        .hero-copy-panel{position:relative;z-index:2;padding:18px 0 25px}
        .hero-eyebrow{display:inline-flex;align-items:center;gap:9px;padding:9px 14px;border:1px solid var(--line);border-radius:30px;background:var(--white);color:var(--purple);font-size:11px;font-weight:800;letter-spacing:.75px}
        .hero-eyebrow i{width:8px;height:8px;border-radius:50%;background:var(--orange);box-shadow:0 0 0 4px var(--orange-soft)}
        .hero-kicker{margin-top:28px;color:var(--orange);font-size:11px;font-weight:900;letter-spacing:1.7px}
        .hero-slide h1{font-family:var(--font-display);color:var(--navy);font-size:clamp(44px,5vw,68px);line-height:1.02;letter-spacing:-3.2px;margin:13px 0 18px;max-width:630px}
        .hero-slide h1 em{font-style:normal;color:var(--purple)}
        .hero-description{max-width:510px;color:var(--muted);font-size:16px;line-height:1.8;margin:0 0 25px}
        .hero-cta{display:flex;gap:12px;flex-wrap:wrap}
        .hero-primary{background:linear-gradient(120deg,var(--purple),var(--purple2));color:var(--white);box-shadow:0 10px 24px rgba(64,33,143,.23);padding:15px 21px}
        .hero-secondary{background:var(--white);color:var(--navy);border:1px solid var(--line);padding:15px 20px}
        .hero-proof{display:flex;gap:20px;flex-wrap:wrap;margin-top:27px;color:var(--muted);font-size:12px;font-weight:700}
        .hero-proof span:first-letter{color:var(--orange)}
        .hero-art{height:390px;position:relative;margin:0 18px 0 0}
        .hero-image-frame{position:absolute;inset:12px 24px 13px 40px;border-radius:34px;overflow:hidden;background:var(--purple-soft);box-shadow:0 28px 65px rgba(17,27,80,.18);border:7px solid rgba(255,255,255,.82)}
        .hero-image-frame:after{content:'';position:absolute;inset:0;background:linear-gradient(145deg,rgba(17,27,80,.03),rgba(17,27,80,.22))}
        .hero-image-frame img{width:100%;height:100%;object-fit:cover;display:block}
        .hero-sticker{position:absolute;z-index:2;background:var(--white);border:1px solid var(--line);border-radius:var(--radius-md);padding:15px 18px;box-shadow:0 15px 38px rgba(17,27,80,.16)}
        .hero-sticker small{display:block;color:var(--purple);font-size:9px;font-weight:900;letter-spacing:1px;margin-bottom:7px}
        .hero-sticker b{display:block;color:var(--navy);font-family:var(--font-display);font-size:18px;line-height:1.2}
        .sticker-top{right:0;top:0;border-top:4px solid var(--orange)}
        .sticker-bottom{left:0;bottom:0;display:flex;align-items:center;gap:12px;padding:13px 16px}
        .sticker-bottom small{margin-bottom:4px}
        .sticker-bottom b{font-size:13px}
        .sticker-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:14px;background:var(--orange-soft);color:var(--orange);font-size:24px;font-weight:900}
        .hero-carousel-footer{height:62px;display:flex;align-items:center;justify-content:space-between;position:relative;z-index:4;margin-top:-62px;pointer-events:none}
        .hero-dots,.hero-controls{display:flex;align-items:center;gap:9px;pointer-events:auto}
        .hero-dot{width:9px;height:9px;border:0;border-radius:20px;background:rgba(17,27,80,.22);padding:0;transition:.25s}
        .hero-dot.active{width:29px;background:var(--orange)}
        .hero-controls{gap:8px;color:var(--navy);font-size:11px;font-weight:800}
        .hero-controls span{margin-right:8px}
        .hero-controls i{font-style:normal;color:var(--muted);margin:0 4px}
        .hero-controls button{width:34px;height:34px;border:1px solid var(--line);background:var(--white);border-radius:50%;color:var(--purple);font-size:23px;line-height:1;box-shadow:var(--shadow-sm)}
        .hero-controls button:hover{background:var(--purple);color:var(--white)}
        @media(max-width:900px){
            .hero-slides,.hero-slide-inner{min-height:720px}
            .hero-slide-inner{grid-template-columns:1fr;gap:8px;padding-top:38px;padding-bottom:95px}
            .hero-copy-panel{padding:0}
            .hero-slide h1{font-size:clamp(42px,7vw,58px)}
            .hero-description{max-width:650px}
            .hero-art{height:280px;margin:0 12px 0 20px}
            .hero-image-frame{inset:5px 20px 10px 28px}
            .hero-carousel-footer{margin-top:-70px;height:60px}
        }
        @media(max-width:600px){
            .hero-slides,.hero-slide-inner{min-height:700px}
            .hero-slide-inner{padding-top:28px;padding-bottom:88px;gap:14px}
            .hero-eyebrow{font-size:9px;padding:8px 11px}
            .hero-kicker{font-size:9px;margin-top:20px}
            .hero-slide h1{font-size:42px;letter-spacing:-2px;margin:10px 0 12px}
            .hero-description{font-size:13px;line-height:1.65;margin-bottom:17px}
            .hero-primary,.hero-secondary{padding:12px 14px;font-size:11px}
            .hero-proof{gap:9px 14px;font-size:10px;margin-top:18px}
            .hero-art{height:245px;margin:0 8px 0 14px}
            .hero-image-frame{border-width:5px;border-radius:24px;inset:4px 14px 8px 22px}
            .hero-sticker{padding:10px 12px;border-radius:var(--radius-sm)}
            .hero-sticker b{font-size:14px}
            .hero-sticker small{font-size:7px}
            .sticker-bottom{gap:8px}
            .sticker-bottom b{font-size:10px}
            .sticker-icon{width:34px;height:34px;font-size:19px}
            .hero-carousel-footer{height:54px;margin-top:-62px}
            .hero-controls button{width:30px;height:30px}
            .hero-dot{width:7px;height:7px}
            .hero-dot.active{width:23px}
        }
        @media(prefers-reduced-motion:reduce){.hero-slide{transition:none}}
    </style>
@endpush

<section class="hero hero-carousel" aria-label="ZOONE ONE featured highlights">
    <div class="hero-slides" id="heroSlides">
        <article class="hero-slide active" data-slide="0">
            <div class="wrap hero-slide-inner">
                <div class="hero-copy-panel">
                    <span class="hero-eyebrow"><i></i> YOUR CITY. MORE POSSIBILITIES.</span>
                    <div class="hero-kicker">THE SMARTER WAY TO SHOP LOCAL</div>
                    <h1>Shop smart.<br><em>Save more.</em></h1>
                    <p class="hero-description">Discover everyday favourites, explore trusted neighbourhood
                        stores and unlock offers waiting around you.</p>
                    <div class="hero-cta">
                        <a class="btn hero-primary" href="{{ route('customer.categories') }}">Explore categories
                            <span>&rarr;</span></a>
                        <a class="btn hero-secondary" href="{{ route('customer.stores') }}">Browse local stores
                            <span>&#8599;</span></a>
                    </div>
                    <div class="hero-proof">
                        <span>&#10022; Local stores</span>
                        <span>&#10022; Great offers</span>
                        <span>&#10022; Easy discovery</span>
                    </div>
                </div>
                <div class="hero-art">
                    <div class="hero-image-frame">
                        <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1100&q=90"
                            alt="A modern retail shopping experience">
                    </div>
                    <div class="hero-sticker sticker-top"><small>DISCOVER MORE</small><b>Local finds.<br>Smart
                            buys.</b></div>
                    <div class="hero-sticker sticker-bottom">
                        <span class="sticker-icon">&#65285;</span>
                        <div><small>OFFERS AROUND YOU</small><b>More value, nearby</b></div>
                    </div>
                </div>
            </div>
        </article>

        <article class="hero-slide" data-slide="1">
            <div class="wrap hero-slide-inner">
                <div class="hero-copy-panel">
                    <span class="hero-eyebrow"><i></i> TRUSTED HELP, CLOSER TO HOME</span>
                    <div class="hero-kicker">YOUR NEIGHBOURHOOD, YOUR CHOICE</div>
                    <h1>Shop local.<br><em>Live easier.</em></h1>
                    <p class="hero-description">Find the stores near you for everyday care, home needs, wellness
                        and the things that keep life moving.</p>
                    <div class="hero-cta">
                        <a class="btn hero-primary" href="{{ route('customer.stores') }}">Find local stores
                            <span>&rarr;</span></a>
                        <a class="btn hero-secondary" href="{{ route('customer.categories') }}">Browse categories
                            <span>&#8599;</span></a>
                    </div>
                    <div class="hero-proof">
                        <span>&#10022; Nearby businesses</span>
                        <span>&#10022; Simple ordering</span>
                        <span>&#10022; More choice</span>
                    </div>
                </div>
                <div class="hero-art">
                    <div class="hero-image-frame">
                        <img src="https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=1100&q=90"
                            alt="A local business serving a customer">
                    </div>
                    <div class="hero-sticker sticker-top"><small>SHOP WITH EASE</small><b>Stores that<br>fit your
                            day.</b></div>
                    <div class="hero-sticker sticker-bottom">
                        <span class="sticker-icon">&#10003;</span>
                        <div><small>LOCAL EXPERTS</small><b>Help is closer than you think</b></div>
                    </div>
                </div>
            </div>
        </article>

        <article class="hero-slide" data-slide="2">
            <div class="wrap hero-slide-inner">
                <div class="hero-copy-panel">
                    <span class="hero-eyebrow"><i></i> EXPLORE WHAT'S AROUND YOU</span>
                    <div class="hero-kicker">A WHOLE WORLD IN YOUR NEIGHBOURHOOD</div>
                    <h1>Everything nearby.<br><em>One simple place.</em></h1>
                    <p class="hero-description">Browse the businesses around you, compare what they stock and
                        order from the ones you trust.</p>
                    <div class="hero-cta">
                        <a class="btn hero-primary" href="{{ route('customer.stores') }}">Explore nearby stores
                            <span>&rarr;</span></a>
                        <a class="btn hero-secondary" href="{{ route('customer.categories') }}">Discover categories
                            <span>&#8599;</span></a>
                    </div>
                    <div class="hero-proof">
                        <span>&#10022; Useful places</span>
                        <span>&#10022; Local discovery</span>
                        <span>&#10022; One platform</span>
                    </div>
                </div>
                <div class="hero-art">
                    <div class="hero-image-frame">
                        <img src="https://images.unsplash.com/photo-1519608487953-e999c86e7455?auto=format&fit=crop&w=1100&q=90"
                            alt="City neighbourhood at dusk">
                    </div>
                    <div class="hero-sticker sticker-top"><small>EXPLORE YOUR CITY</small><b>Find what you<br>need,
                            nearby.</b></div>
                    <div class="hero-sticker sticker-bottom">
                        <span class="sticker-icon">&#8982;</span>
                        <div><small>DISCOVER LOCAL</small><b>Places around your location</b></div>
                    </div>
                </div>
            </div>
        </article>
    </div>

    <div class="wrap hero-carousel-footer">
        <div class="hero-dots" role="tablist" aria-label="Choose banner slide">
            <button type="button" class="hero-dot active" aria-label="Show slide 1" aria-selected="true"
                onclick="showHeroSlide(0)"></button>
            <button type="button" class="hero-dot" aria-label="Show slide 2" aria-selected="false"
                onclick="showHeroSlide(1)"></button>
            <button type="button" class="hero-dot" aria-label="Show slide 3" aria-selected="false"
                onclick="showHeroSlide(2)"></button>
        </div>
        <div class="hero-controls">
            <span id="heroCount">01 <i>/</i> 03</span>
            <button type="button" onclick="changeHeroSlide(-1)" aria-label="Previous banner">&lsaquo;</button>
            <button type="button" onclick="changeHeroSlide(1)" aria-label="Next banner">&rsaquo;</button>
        </div>
    </div>
</section>

@push('scripts')
    <script>
        (function () {
            'use strict';

            var index = 0;
            var timer = null;

            window.showHeroSlide = function (to) {
                var slides = Array.prototype.slice.call(document.querySelectorAll('.hero-slide'));
                var dots = Array.prototype.slice.call(document.querySelectorAll('.hero-dot'));

                if (!slides.length) {
                    return;
                }

                index = (to + slides.length) % slides.length;

                slides.forEach(function (slide, i) {
                    slide.classList.toggle('active', i === index);
                });

                dots.forEach(function (dot, i) {
                    dot.classList.toggle('active', i === index);
                    dot.setAttribute('aria-selected', i === index ? 'true' : 'false');
                });

                var count = document.getElementById('heroCount');

                if (count) {
                    count.innerHTML = String(index + 1).padStart(2, '0') + ' <i>/</i> '
                        + String(slides.length).padStart(2, '0');
                }
            };

            function restart() {
                clearInterval(timer);
                timer = setInterval(function () {
                    window.showHeroSlide(index + 1);
                }, 6000);
            }

            window.changeHeroSlide = function (step) {
                window.showHeroSlide(index + step);
                restart();
            };

            window.showHeroSlide(0);
            restart();

            var carousel = document.querySelector('.hero-carousel');

            if (carousel) {
                carousel.addEventListener('mouseenter', function () { clearInterval(timer); });
                carousel.addEventListener('focusin', function () { clearInterval(timer); });
                carousel.addEventListener('mouseleave', restart);
                carousel.addEventListener('focusout', restart);
            }
        })();
    </script>
@endpush
