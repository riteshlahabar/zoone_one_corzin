{{--
    Page CSS for /c/{category}, converted from the design page's own <style>
    block to the normalized tokens in public/assets/customer/tokens.css.

    Nothing here is a token definition and nothing here restates a shell
    primitive. In particular .price, .old, .rating, section, .breadcrumb, the
    form kit (.field/.req/.field-error/.is-invalid) and the table kit all come
    from chrome.css, and where the design page disagreed cosmetically the
    shell's version is accepted. Raw hexes appear only as gradient stops and
    alpha washes the design genuinely has and no token covers.
--}}
/* --- Hero ---------------------------------------------------------------- */
.page-hero{background:linear-gradient(115deg,var(--navy),#30206F 65%,var(--purple));color:var(--white);padding:0 0 38px;position:relative;overflow:hidden}
.page-hero:after{content:'\2726';position:absolute;font-size:260px;right:8%;top:-90px;color:rgba(255,255,255,.05);pointer-events:none}
#catalog-listing .breadcrumb{color:rgba(255,255,255,.84);position:relative;z-index:1}
#catalog-listing .breadcrumb a{color:var(--orange)}
#catalog-listing .breadcrumb a:hover{color:var(--white)}
.hero-row{display:flex;justify-content:space-between;align-items:center;gap:30px;position:relative;z-index:1}
.hero-row h1{font-family:var(--font-display);font-size:clamp(30px,4vw,44px);font-weight:800;margin:0 0 10px;letter-spacing:-1.3px}
.hero-row p{margin:0;color:rgba(255,255,255,.86);font-size:16px;max-width:650px;line-height:1.6}
.hero-title{display:flex;align-items:center;gap:20px}
.hero-thumb{flex:0 0 auto;width:88px;height:88px;border-radius:22px;object-fit:cover;background:var(--white);border:2px solid rgba(255,255,255,.25)}
.hero-stat{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-radius:var(--radius-md);padding:17px 22px;min-width:160px}
.hero-stat b{font-family:var(--font-display);font-size:25px;display:block;color:var(--orange)}
.hero-stat span{font-size:12px;color:rgba(255,255,255,.86)}

/* --- Sub-category strip and promo ---------------------------------------- */
.subcats{display:flex;gap:10px;overflow-x:auto;padding:22px 0 18px;scrollbar-width:none}
.subcats::-webkit-scrollbar{display:none}
.subcats button{white-space:nowrap;border:1px solid var(--line);border-radius:30px;padding:10px 17px;font-size:13px;font-weight:700;color:var(--muted);background:var(--white)}
.subcats button.active,.subcats button:hover{background:var(--purple);color:var(--white);border-color:var(--purple)}
.promo-strip{display:flex;align-items:center;justify-content:space-between;gap:20px;background:var(--orange-soft);border:1px solid rgba(245,130,0,.22);border-radius:var(--radius-md);padding:17px 22px;margin:4px 0 25px}
.promo-strip b{font-family:var(--font-display);color:var(--navy);font-size:16px}
.promo-strip p{margin:4px 0 0;color:var(--muted);font-size:13px}
.promo-tag{background:var(--orange);color:var(--white);border-radius:9px;padding:10px 15px;font-size:12px;font-weight:800;white-space:nowrap}

/* --- Two-column listing -------------------------------------------------- */
.listing-layout{display:grid;grid-template-columns:245px 1fr;gap:28px;padding-bottom:65px}

/* --- Filter rail --------------------------------------------------------- */
.filters{border:1px solid var(--line);border-radius:var(--radius-md);padding:20px;height:max-content;position:sticky;top:var(--sticky-top);background:var(--white)}
.filter-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}
.filter-head b{font-family:var(--font-display);font-size:18px;color:var(--navy)}
.filters .clear{border:0;background:none;color:var(--purple);font-weight:700;font-size:12px;padding:0}
.filter-group{padding:17px 0;border-top:1px solid var(--line)}
.filter-group h4{font-family:var(--font-display);margin:0 0 13px;color:var(--navy);font-size:14px}
.filter-group label{display:flex;align-items:center;gap:9px;margin:11px 0;color:var(--muted);font-size:13px}
.filter-group input[type=checkbox]{accent-color:var(--purple);width:auto;height:auto}
.filter-note{margin:0;color:var(--muted);font-size:12px}
.price-inputs{display:flex;flex-wrap:wrap;gap:8px}
.price-inputs .field{flex:1 1 calc(50% - 4px);min-width:0;margin-bottom:0}
.price-inputs .field input{height:42px;border-radius:9px;font-size:13px}
.apply{width:100%;background:var(--purple);color:var(--white);border:0;border-radius:11px;padding:12px;font-weight:800;font-size:13px;margin-top:4px}
.apply:hover{background:var(--purple2)}
.apply[disabled]{opacity:.6}

/* --- Results header ------------------------------------------------------ */
.results-top{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:18px}
.results-top h2{font-family:var(--font-display);font-size:23px;color:var(--navy);margin:0 0 4px;letter-spacing:-.5px}
.results-top p{margin:0;color:var(--muted);font-size:13px}
.sort{border:1px solid var(--line);border-radius:10px;padding:11px 13px;background:var(--white);color:var(--ink);font-size:13px;font-weight:600}

/* --- Product grid -------------------------------------------------------- */
.product-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:17px}
.product-card{border:1px solid var(--line);border-radius:var(--radius-md);overflow:hidden;background:var(--white);position:relative;transition:.22s;min-width:0}
.product-card:hover{transform:translateY(-5px);box-shadow:var(--shadow-sm);border-color:rgba(64,33,143,.22)}
.product-image{height:205px;background:var(--surface);position:relative;overflow:hidden}
.product-image img{width:100%;height:100%;max-width:100%;object-fit:cover;transition:transform .35s}
.product-card:hover .product-image img{transform:scale(1.05)}
.product-info{padding:15px}
.vendor{font-size:11px;color:var(--muted);margin-bottom:7px}
.product-info h3{font-size:14px;line-height:1.4;color:var(--navy);margin:0 0 8px;min-height:39px}
.product-info h3 a:hover{color:var(--purple)}
.price-row{display:flex;align-items:baseline;gap:7px;margin-bottom:13px}
.price-row .unit{white-space:nowrap;font-size:12px;color:var(--muted);margin-left:auto}
.add-cart{display:grid;place-items:center;min-height:40px;width:100%;border:1px solid var(--purple);background:var(--white);color:var(--purple);border-radius:10px;padding:10px;font-size:12px;font-weight:800;transition:.2s}
.add-cart:hover{background:var(--purple);color:var(--white)}
.add-cart[disabled]{opacity:.6}
@include('customer::cart.card-button-css')
.cardstep{border-radius:10px;background:var(--white);color:var(--purple);box-shadow:inset 0 0 0 1px var(--purple)}
@media(hover:hover){.cardstep button:hover{background:var(--purple);color:var(--white)}}
.cardbuy{background:var(--purple);color:var(--white)}
.cardbuy:hover{background:var(--purple2)}
.delivery{font-size:11px;color:var(--muted);margin-top:9px}
.empty-note{padding:30px;text-align:center;color:var(--muted);border:1px dashed var(--line);border-radius:var(--radius-md)}

/* --- Pagination ---------------------------------------------------------- */
#catalog-listing .pagination{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-top:28px}
#catalog-listing .pagination button{width:37px;height:37px;border:1px solid var(--line);border-radius:10px;background:var(--white);color:var(--muted);font-size:13px;font-weight:700}
#catalog-listing .pagination button.active{background:var(--purple);color:var(--white);border-color:var(--purple)}
#catalog-listing .pagination button[disabled]{opacity:.45}

/* --- Responsive ---------------------------------------------------------- */
@media(max-width:950px){
    .listing-layout{grid-template-columns:210px 1fr;gap:18px}
    .product-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .product-image{height:190px}
}
@media(max-width:680px){
    .hero-row{align-items:flex-start;flex-direction:column}
    .hero-stat{display:none}
    .listing-layout{display:block}
    .filters{position:static;margin-bottom:20px}
    .product-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .product-image{height:150px}
    .product-info{padding:11px}
    .product-info h3{font-size:12px}
    .results-top{align-items:stretch;flex-direction:column}
    .sort{width:100%}
    .promo-strip{padding:14px;align-items:flex-start;flex-direction:column}
    .promo-tag{font-size:10px}
    .hero-row p{font-size:14px}
    .hero-thumb{width:60px;height:60px;border-radius:16px}
}
@media(max-width:390px){
    .product-grid{grid-template-columns:1fr}
    .product-image{height:170px}
}
