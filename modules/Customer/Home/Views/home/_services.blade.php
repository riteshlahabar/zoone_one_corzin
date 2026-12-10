{{--
    Services near you. Real data: the service categories admin created under
    the live Services verticals (up to three), each opening its provider list.
    Artwork is the category's own image URL, else the neutral placeholder.
--}}
@push('styles')
    <style>
        .servicegrid-modern{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
        .service-modern{background:var(--white);border:1px solid var(--line);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow-sm);transition:.25s}
        .service-modern:hover{transform:translateY(-5px);box-shadow:var(--shadow)}
        .service-photo{height:220px;position:relative;overflow:hidden;background:var(--surface)}
        .service-photo img{width:100%;height:100%;object-fit:cover;transition:transform .45s}
        .service-modern:hover .service-photo img{transform:scale(1.05)}
        .service-info{padding:19px}
        .service-meta{display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:10px;color:var(--purple);font-weight:800;letter-spacing:.45px}
        .service-info h3{font-family:var(--font-display);font-size:26px;margin:10px 0 7px}
        .service-bottom{display:flex;justify-content:space-between;align-items:center;gap:10px;border-top:1px solid var(--line);padding-top:14px;margin-top:15px}
        .service-bottom small{font-size:11px;color:var(--muted)}
        .service-bottom a{font-size:12px;color:var(--purple);font-weight:800;white-space:nowrap}
        .service-empty{font-size:14px;color:var(--muted);margin:0}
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
            <a class="textlink" href="{{ route('customer.services') }}">View all services &#8599;</a>
        </div>

        @if ($serviceTiles === [])
            <p class="service-empty">No services are listed yet. Please check back shortly.</p>
        @else
            <div class="servicegrid servicegrid-modern">
                @foreach ($serviceTiles as $tile)
                    <article class="service-modern">
                        <div class="service-photo">
                            <img src="{{ $tile['photo'] }}" alt="{{ $tile['name'] }}" loading="lazy">
                        </div>
                        <div class="service-info">
                            <div class="service-meta"><span>{{ $tile['label'] }}</span></div>
                            <h3>{{ $tile['name'] }}</h3>
                            <div class="service-bottom">
                                <small>&#9673; Local professionals</small>
                                <a href="{{ $tile['url'] }}">Explore services &#8599;</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
