{{--
    Page CSS for `/categories`, pushed into the layout's `styles` stack.

    Lifted from `zoone_one_all_categories.html`, with every neutral, brand,
    radius and shadow replaced by a token from tokens.css. The only raw hexes
    left are gradient stops and alpha washes the design genuinely has and no
    token covers. Rules are one per line, as chrome.css writes them.

    Nothing here redefines a shell primitive: `.wrap`, `section`,
    `.softsection`, `.breadcrumb`, `.sectionhead`, `.kicker`, `.panel` and
    `.btn` all come from chrome.css untouched.
--}}
<style>
    /* --- Hero ------------------------------------------------------------ */
    .hero{padding:54px 0 45px;overflow:hidden;background:radial-gradient(circle at 87% 16%,#EEE7FF 0,transparent 29%),radial-gradient(circle at 9% 95%,var(--orange-soft) 0,transparent 26%),linear-gradient(115deg,#F8F7FF,var(--white) 64%,#FFF8F1)}
    .hero .breadcrumb a{color:var(--purple);font-weight:700}
    .hero-grid{display:grid;grid-template-columns:1.1fr .9fr;align-items:center;gap:36px}
    .hero h1{font:800 clamp(38px,4.5vw,58px)/1.08 var(--font-display);letter-spacing:-2px;color:var(--navy);margin:18px 0 14px}
    .hero h1 span{color:var(--orange)}
    .hero p{font-size:16px;line-height:1.8;color:var(--muted);max-width:610px;margin:0}
    .eyebrow{display:inline-flex;align-items:center;gap:8px;padding:8px 13px;border-radius:30px;background:var(--white);border:1px solid #E9E1FB;color:var(--purple);font-size:11px;font-weight:800;letter-spacing:.5px}
    .eyebrow:before{content:'';width:8px;height:8px;border-radius:50%;background:var(--orange);box-shadow:0 0 0 4px var(--orange-soft)}

    /* --- Hero art panel -------------------------------------------------- */
    .hero-art{position:relative;min-height:240px;border-radius:30px;padding:28px;display:flex;align-items:end;overflow:hidden;box-shadow:var(--shadow);background:linear-gradient(135deg,#211B60,#5630A4 58%,var(--orange))}
    .hero-art:before,.hero-art:after{content:'';position:absolute;border:1px solid rgba(255,255,255,.2);border-radius:50%}
    .hero-art:before{width:330px;height:330px;right:-50px;top:-170px}
    .hero-art:after{width:220px;height:220px;right:45px;top:-105px}
    .artcopy{position:relative;z-index:1;color:var(--white);max-width:270px}
    .artcopy small{font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#FFD7AC;font-weight:800}
    .artcopy h2{font:800 27px/1.18 var(--font-display);margin:10px 0}
    .artcopy p{color:#EEE7FF;font-size:13px;line-height:1.6}
    .articon{position:absolute;right:35px;bottom:24px;font-size:105px;opacity:.95;filter:drop-shadow(0 12px 15px rgba(23,14,74,.33))}

    /* --- Quick chip rail ------------------------------------------------- */
    .quick{background:var(--white);border-bottom:1px solid var(--line)}
    .quickrow{display:flex;gap:12px;overflow:auto;padding:20px 28px;scrollbar-width:none}
    .quickrow::-webkit-scrollbar{display:none}
    .chip{white-space:nowrap;border:1px solid var(--line);background:var(--white);padding:11px 17px;border-radius:30px;font-size:12px;font-weight:800;color:var(--muted);transition:.2s}
    .chip:hover,.chip.active{background:var(--navy);border-color:var(--navy);color:var(--white);box-shadow:var(--shadow-sm)}

    /* --- Category grid --------------------------------------------------- */
    .category-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
    .cat-card{position:relative;min-height:220px;border-radius:21px;overflow:hidden;background:var(--surface);isolation:isolate;box-shadow:var(--shadow-sm);transition:transform .25s,box-shadow .25s}
    .cat-card:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
    .cat-card img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:-2;transition:transform .5s}
    .cat-card:hover img{transform:scale(1.07)}
    .cat-card:after{content:'';position:absolute;inset:0;z-index:-1;background:linear-gradient(0deg,rgba(12,17,51,.88),rgba(12,17,51,.08) 72%)}

    /* Art stand-in when a category carries no image. The tone rotates by
       position, the way the design rotates its own tile tints. */
    .cat-art{position:absolute;inset:0;z-index:-2;display:grid;place-items:center;font-family:var(--font-display);font-size:92px;font-weight:800;color:rgba(255,255,255,.3)}
    .cat-card.tone-0 .cat-art{background:linear-gradient(135deg,var(--purple),var(--purple2))}
    .cat-card.tone-1 .cat-art{background:linear-gradient(135deg,var(--navy),var(--purple))}
    .cat-card.tone-2 .cat-art{background:linear-gradient(135deg,#2A1C6B,var(--orange))}

    /* --- Card copy ------------------------------------------------------- */
    .cat-info{position:absolute;left:20px;right:18px;bottom:18px;color:var(--white)}
    .cat-info small{font-size:10px;color:#FFD4A4;font-weight:800;letter-spacing:1px;text-transform:uppercase}
    .cat-info h3{font:800 20px var(--font-display);margin:5px 0}
    .cat-info p{font-size:11px;color:#E5E6F2;margin:0}
    .cat-info b{display:inline-grid;place-items:center;width:28px;height:28px;border-radius:50%;background:var(--orange);color:var(--white);position:absolute;right:0;bottom:1px}

    /* --- Empty states ---------------------------------------------------- */
    .cat-note{margin:0;color:var(--muted);font-size:14px}
    .cat-empty{text-align:center}
    .cat-empty h2{font-family:var(--font-display);font-size:24px;color:var(--navy);margin:0 0 8px}
    .cat-empty p{color:var(--muted);font-size:14px;margin:0 0 18px}

    @media (max-width:1000px){
        .hero-grid{grid-template-columns:1fr .8fr}
        .category-grid{grid-template-columns:repeat(3,1fr)}
    }

    @media (max-width:720px){
        .hero-grid{grid-template-columns:1fr}
        .hero-art{min-height:210px}
        .quickrow{padding:16px 17px}
        .category-grid{grid-template-columns:1fr 1fr}
    }

    @media (max-width:390px){
        .cat-card{min-height:160px}
        .cat-art{font-size:64px}
    }
</style>
