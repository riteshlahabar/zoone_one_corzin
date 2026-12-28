{{--
    Item detail page CSS, lifted from the <main> half of
    `zoone_one_product_details_modern.html` with every neutral hex replaced by a
    token from tokens.css. Included from detail.blade.php's @push('styles').

    Nothing the shell already owns is restated here: .wrap, section, .btn,
    .breadcrumb, .panel, .price, .field/.req/.field-error/.is-invalid and the
    responsive chrome all come from chrome.css. The hero price gets its own
    class rather than re-styling the shared .price primitive.
--}}
.detail-hero{
    padding:0 0 54px;
    background:
        radial-gradient(ellipse at 12% 8%, var(--orange-soft) 0, transparent 28%),
        radial-gradient(ellipse at 90% 0%, rgba(64,33,143,.07) 0, transparent 32%),
        var(--white);
}
.product-layout{display:grid;grid-template-columns:minmax(0,1.03fr) minmax(420px,.97fr);gap:34px;align-items:start}

/* --- Gallery ----------------------------------------------------------- */
.gallery{position:sticky;top:var(--sticky-top);padding:16px;background:var(--white);border:1px solid var(--line);border-radius:28px;box-shadow:var(--shadow)}
.main-photo{position:relative;min-height:480px;border-radius:var(--radius);background:linear-gradient(145deg,var(--surface),var(--orange-soft));display:grid;place-items:center;overflow:hidden}
.main-photo:before{content:"";position:absolute;width:390px;height:390px;border:1px solid rgba(64,33,143,.07);border-radius:50%;box-shadow:0 0 0 35px rgba(64,33,143,.03),0 0 0 75px rgba(245,130,0,.03)}
.main-photo img{position:relative;z-index:1;width:88%;height:420px;object-fit:contain;mix-blend-mode:multiply;transition:transform .35s}
.main-photo .photo-link{display:grid;place-items:center;width:100%;position:relative;z-index:1;cursor:zoom-in}
.main-photo:hover img{transform:scale(1.045)}
.zoom-note{pointer-events:none;position:absolute;z-index:2;bottom:16px;left:50%;transform:translateX(-50%);background:rgba(255,255,255,.85);border:1px solid var(--line);border-radius:30px;padding:8px 14px;color:var(--muted);font-size:11px;white-space:nowrap}

/* --- The buy panel ----------------------------------------------------- */
.product-info{padding:27px 28px 25px;background:var(--white);border:1px solid var(--line);border-radius:28px;box-shadow:var(--shadow)}
.store-tag{display:inline-block;background:var(--purple-soft);color:var(--purple);border:1px solid rgba(64,33,143,.14);border-radius:30px;padding:8px 12px;font-size:10px;font-weight:800;letter-spacing:1px}
.product-info h1{font-family:var(--font-display);font-size:clamp(28px,3vw,38px);line-height:1.12;font-weight:800;color:var(--navy);letter-spacing:-1.3px;margin:18px 0 12px}
.unit-line{display:flex;align-items:center;gap:9px;flex-wrap:wrap;font-size:12px;color:var(--muted);padding-bottom:18px;border-bottom:1px solid var(--line)}
.unit-line b{color:var(--navy)}
.price-row{display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 12px;margin-top:18px}
.detail-price{font-family:var(--font-display);font-size:34px;font-weight:800;color:var(--navy);letter-spacing:-1px}
.tax-note{font-size:11px;color:var(--muted);margin-top:5px}
.stock-note{margin-top:14px;font-size:12px;font-weight:800;color:var(--green)}
.stock-note.closed{color:var(--amber)}
.info-label{font-size:13px;font-weight:800;color:var(--navy);margin:20px 0 10px}
.option-row{display:flex;flex-wrap:wrap;gap:10px}
.option-chip{display:flex;flex-direction:column;align-items:flex-start;gap:2px;min-width:96px;padding:10px 14px;border:1.5px solid var(--line);border-radius:14px;background:var(--white);cursor:pointer;transition:border-color .15s,box-shadow .15s}
.option-chip b{font-size:13px;color:var(--navy)}
.option-chip span{font-size:12px;color:var(--muted)}
.option-chip .option-stock{font-size:11px;color:var(--green,#1f9d55)}
.option-chip:hover:not(:disabled){border-color:var(--purple)}
.option-chip.active{border-color:var(--purple);box-shadow:0 0 0 3px var(--purple-soft)}
.option-chip.active span{color:var(--purple);font-weight:700}
.option-chip:disabled{opacity:.5;cursor:not-allowed;text-decoration:line-through}
.low-stock-note{margin:12px 0 0;font-size:12px;font-weight:800;color:var(--amber)}

.buy-row{display:grid;grid-template-columns:120px 1fr 1fr;gap:10px;margin:8px 0 18px}
.qty{display:flex;align-items:center;justify-content:space-between;border:1px solid var(--line);border-radius:var(--radius-sm);padding:0 8px;background:var(--white)}
.qty button{border:0;background:none;color:var(--purple);font-size:21px;width:26px;line-height:1}
.qty button[disabled]{color:var(--muted);cursor:not-allowed}
.qty span{font-weight:800;color:var(--navy);font-size:14px}
.buy-row .btn{border-radius:var(--radius-sm);padding:14px 12px;font-size:13px}
.btn-cart{background:var(--purple);color:var(--white);box-shadow:0 8px 18px rgba(64,33,143,.16)}
.btn-buy{background:var(--orange);color:var(--white);box-shadow:0 8px 18px rgba(245,130,0,.16)}
.buy-row .btn:not([disabled]):hover{transform:translateY(-2px);filter:brightness(1.04)}
.qty-error{display:block;margin:0 0 12px;font-size:12px;color:var(--red)}

.item-notice{margin:0 0 16px;padding:11px 14px;border-radius:var(--radius-sm);font-size:12px;font-weight:700;background:var(--purple-soft);color:var(--purple)}
.item-notice.failed{background:rgba(214,75,75,.08);color:var(--red)}

/* --- Delivery check, trust strip and the store card -------------------- */
.save-row{display:flex;gap:10px;margin-bottom:18px}
.delivery-box{border:1px solid var(--line);border-radius:var(--radius-md);padding:15px;background:var(--surface)}
.delivery-box>b{font-size:13px;color:var(--navy)}
.pin-row{display:flex;gap:8px;margin-top:11px;align-items:flex-start}
.pin-row .field{flex:1;min-width:0;margin-bottom:0}
.pin-row .field label{font-size:12px}
.pin-row button{border:0;border-radius:var(--radius-sm);background:var(--navy);color:var(--white);padding:0 18px;height:46px;margin-top:26px;font-weight:800}
.delivery-result{font-size:12px;margin-top:9px;font-weight:800}
.delivery-result.yes{color:var(--green)}
.delivery-result.no{color:var(--red)}

.trust-row{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:18px 0}
.trust{background:var(--surface);border-radius:12px;padding:11px 9px;color:var(--muted);font-size:10px}
.trust strong{display:block;color:var(--navy);font-size:11px;margin-bottom:4px}

.seller-box{display:flex;align-items:center;gap:12px;border:1px solid var(--line);border-radius:var(--radius-md);padding:13px;margin-top:18px;background:var(--white)}
.seller-avatar{width:44px;height:44px;min-width:44px;border-radius:14px;background:linear-gradient(135deg,var(--navy),var(--purple));color:var(--white);display:grid;place-items:center;font-weight:900;font-size:14px}
.seller-avatar.is-logo{object-fit:cover;background:var(--white);border:1px solid var(--line)}
.seller-box b{color:var(--navy);font-size:13px}
.seller-box small{display:block;color:var(--muted);font-size:11px;margin-top:4px}
.seller-box>a{margin-left:auto;color:var(--purple);font-size:11px;font-weight:800;white-space:nowrap}

/* --- Tabs -------------------------------------------------------------- */
.details-tabs{background:var(--white);border:1px solid var(--line);border-radius:var(--radius);padding:24px;margin:28px 0;box-shadow:var(--shadow-sm)}
.tab-buttons{display:flex;gap:8px;border-bottom:1px solid var(--line);padding-bottom:12px;overflow:auto}
.tab-btn{border:0;background:none;padding:11px 17px;color:var(--muted);font-weight:800;white-space:nowrap;border-radius:30px}
.tab-btn.active{background:var(--navy);color:var(--white)}
.tab-panel{padding:20px 4px 4px;color:var(--muted);font-size:14px;line-height:1.8}
.tab-panel h3{font-family:var(--font-display);color:var(--navy);margin:0 0 10px;font-size:19px}
.spec-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.spec{overflow-wrap:anywhere;border:1px solid var(--line);border-radius:14px;padding:15px;background:var(--surface)}
.spec b{display:block;color:var(--navy);font-size:12px;margin-bottom:4px}
.spec span{color:var(--muted);font-size:13px;white-space:pre-line}
.spec-text{margin-top:16px;overflow-wrap:anywhere}
.spec-text p,.spec-text ul,.spec-text ol{margin:0 0 10px}
.spec-text p:empty{display:none}
.spec-text h3{font-size:16px;margin:16px 0 6px}
.spec-text ul,.spec-text ol{padding-left:22px}
.spec-text ul{list-style:disc}
.spec-text ol{list-style:decimal}
.spec-text li{display:list-item}
.spec-text li>ul,.spec-text li>ol{margin-bottom:0}
.spec-text strong,.spec-text b{color:var(--navy);font-weight:700}

/* --- You may also like ------------------------------------------------- */
.related{padding:20px 0 65px;background:var(--surface)}
.related h2{font-family:var(--font-display);font-size:29px;font-weight:800;color:var(--navy);margin:0}
.related p{color:var(--muted);font-size:14px;margin:6px 0 0}
.related-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-top:20px}
.related-cell{position:relative;display:flex;flex-direction:column;gap:12px;min-width:0;padding:15px;background:var(--white);border:1px solid var(--line);border-radius:17px;transition:.2s}
.related-cell:hover{box-shadow:var(--shadow-sm);transform:translateY(-2px)}
/* Takes the room left, so the buttons of one row line up. */
.related-card{flex:1;min-width:0}
.related-card img{width:100%;height:150px;object-fit:contain}
.related-card b{display:block;color:var(--navy);margin:9px 0 5px;font-size:14px;overflow-wrap:anywhere}
/* Add as outlined, Buy Now in the colour of the page's own. */
.relatedbtn{display:grid;place-items:center;width:100%;min-height:40px;padding:9px 8px;border:1px solid var(--purple);border-radius:var(--radius-sm);background:var(--white);color:var(--purple);font-size:12px;font-weight:800;text-align:center;transition:.2s}
.relatedbtn[disabled]{opacity:.6}
@include('customer::cart.card-button-css')
.cardstep{border-radius:var(--radius-sm);background:var(--white);color:var(--purple);box-shadow:inset 0 0 0 1px var(--purple)}
.relatedbtn.cardbuy{border-color:var(--orange);background:var(--orange);color:var(--white)}
@media(hover:hover){
    .relatedbtn:not(.cardbuy):hover,.cardstep button:hover{background:var(--purple);color:var(--white)}
    .relatedbtn.cardbuy:hover{filter:brightness(1.04)}
}
.related+.related{padding-top:0}
.related-head{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;padding-top:28px}
.related-more{color:var(--purple);font-size:13px;font-weight:800;white-space:nowrap}

/* --- Gallery rail, compare-at price, store line, returns --------------- */
.gallery.has-thumbs{display:grid;grid-template-columns:78px 1fr;gap:12px}
.thumbs{display:flex;flex-direction:column;gap:10px;max-height:480px;overflow:auto}
.thumb{border:1px solid var(--line);background:var(--white);border-radius:14px;padding:5px;cursor:pointer;height:76px;flex:none}
.thumb.active{border:2px solid var(--orange)}
.thumb img{width:100%;height:100%;object-fit:contain}
.old-price{text-decoration:line-through;color:var(--muted);font-size:16px}
.discount{white-space:nowrap;background:var(--orange-soft);color:#d66d00;padding:6px 9px;border-radius:8px;font-size:12px;font-weight:800}
.sold-by{font-size:13px;color:var(--muted);margin:0 0 12px}
.sold-by a{color:var(--purple);font-weight:800}
.returns-box{border:1px solid var(--line);border-radius:var(--radius-md);padding:13px 15px;margin-top:12px;font-size:12px;color:var(--muted)}
.returns-box>b{color:var(--navy);font-size:13px}
.returns-box p{margin:6px 0}
.returns-box button{border:0;background:none;padding:0;color:var(--purple);font-weight:800;font-size:12px}

@media(max-width:900px){
    .product-layout{grid-template-columns:minmax(0,1fr);gap:20px}
    .gallery{position:relative;top:auto}
    .main-photo{min-height:400px}
    .main-photo img{height:350px}
    .related-grid{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:600px){
    .detail-hero{padding-bottom:35px}
    .gallery{padding:10px;border-radius:20px}
    .main-photo{min-height:320px}
    .main-photo img{height:290px}
    .product-info{padding:21px 17px;border-radius:20px}
    .buy-row{grid-template-columns:100px 1fr 1fr;gap:7px}
    .buy-row .btn{font-size:11px;padding:13px 5px}
    .trust-row{grid-template-columns:1fr}
    .trust{display:flex;justify-content:space-between;gap:10px}
    .details-tabs{padding:15px;border-radius:18px}
    .spec-grid{grid-template-columns:minmax(0,1fr)}
    .gallery.has-thumbs{grid-template-columns:1fr}
    .thumbs{flex-direction:row;order:2;overflow:auto}
    .thumb{width:64px;height:64px;flex:none}
    .related-grid{gap:10px}
    .related-cell{padding:10px}
    .related-card img{height:115px}
}
