{{-- Page CSS for /offers/{id}, from zoone_one_offer_details.html, scoped to #offerDetails. --}}
@push('styles')
    <style>
        #offerDetails .hero{height:310px;border-radius:26px;overflow:hidden;position:relative;background:var(--navy)}
        #offerDetails .hero img{width:100%;height:100%;object-fit:cover;opacity:.58}
        #offerDetails .hero:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,#101943 0%,rgba(23,28,75,.86) 42%,rgba(23,28,75,.12) 100%)}
        #offerDetails .hero-label{position:absolute;z-index:2;left:42px;right:30px;bottom:35px;color:var(--white)}
        #offerDetails .eyebrow{font-size:11px;letter-spacing:1.7px;font-weight:900;color:#FFBD70}
        #offerDetails .hero-label h1{font-family:var(--font-display);font-size:clamp(32px,4vw,48px);letter-spacing:-1.7px;margin:10px 0}
        #offerDetails .hero-label p{font-size:14px;color:#E2E3EF;margin:0}
        #offerDetails .content{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(310px,.8fr);gap:25px;align-items:start;padding:28px 0 45px}
        #offerDetails .panel{background:var(--white);border:1px solid var(--line);border-radius:22px;box-shadow:var(--shadow-sm)}
        #offerDetails .offer-main{padding:26px}
        #offerDetails .offer-top{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        #offerDetails .badge{background:var(--orange-soft);color:#D86E00;border-radius:9px;padding:8px 11px;font-size:12px;font-weight:900}
        #offerDetails .category{font-size:11px;letter-spacing:1.1px;color:var(--purple);font-weight:900;text-transform:uppercase}
        #offerDetails .offer-main h2{font-family:var(--font-display);font-size:30px;letter-spacing:-1px;color:var(--navy);margin:16px 0 8px}
        #offerDetails .lead{font-size:14px;line-height:1.7;color:var(--muted);margin:0 0 18px}
        #offerDetails .price-box{display:flex;align-items:center;gap:12px;flex-wrap:wrap;background:linear-gradient(100deg,var(--purple-soft),var(--orange-soft));border:1px solid var(--line);border-radius:16px;padding:16px 18px;margin:20px 0}
        #offerDetails .price{font-size:24px;font-weight:900;color:var(--navy)}
        #offerDetails .old{font-size:13px;color:var(--muted)}
        #offerDetails .save{font-size:12px;color:var(--green);font-weight:800;flex-basis:100%}
        #offerDetails .section-title{font-family:var(--font-display);font-size:17px;color:var(--navy);margin:25px 0 12px}
        #offerDetails .detail-list{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        #offerDetails .detail-item{display:flex;gap:11px;padding:14px;border:1px solid var(--line);border-radius:14px}
        #offerDetails .detail-icon{width:36px;height:36px;flex:0 0 36px;border-radius:11px;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center}
        #offerDetails .detail-item b{display:block;font-size:12px;color:var(--navy);margin:2px 0 4px}
        #offerDetails .detail-item small{font-size:11px;color:var(--muted);line-height:1.5}
        #offerDetails .terms{font-size:12px;line-height:1.85;color:var(--muted);padding-left:18px}
        #offerDetails .terms li{padding-left:3px;margin:4px 0}
        #offerDetails .business{padding:21px;margin-top:17px;display:flex;align-items:center;gap:13px}
        #offerDetails .business img,#offerDetails .business .initial{width:62px;height:62px;object-fit:cover;border-radius:15px;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-weight:900;font-size:24px;flex:0 0 62px}
        #offerDetails .business b{display:block;font-size:14px;color:var(--navy);margin-bottom:4px}
        #offerDetails .business small{font-size:11px;color:var(--muted);line-height:1.5}
        #offerDetails .business a{margin-left:auto;color:var(--purple);font-size:11px;font-weight:850;white-space:nowrap}
        #offerDetails .claim-card{padding:24px;position:sticky;top:var(--sticky-top)}
        #offerDetails .claim-card h3{font-family:var(--font-display);font-size:21px;color:var(--navy);margin:0 0 7px}
        #offerDetails .claim-card>p{font-size:12px;color:var(--muted);line-height:1.6;margin:0 0 17px}
        #offerDetails .coupon{border:1px dashed var(--purple2);background:var(--purple-soft);border-radius:13px;padding:15px;margin:17px 0;text-align:center}
        #offerDetails .coupon small{display:block;color:var(--muted);font-size:10px;letter-spacing:1px;font-weight:800}
        #offerDetails .coupon strong{display:block;color:var(--purple);font-size:22px;letter-spacing:2px;margin:6px 0}
        #offerDetails .copy{border:1px solid var(--line);background:var(--white);border-radius:9px;padding:9px 15px;color:var(--purple);font-size:11px;font-weight:850;cursor:pointer}
        #offerDetails .validity{background:var(--orange-soft);border:1px solid var(--line);color:#A85A00;border-radius:13px;padding:13px;font-size:12px;line-height:1.6;margin:16px 0}
        #offerDetails .claim-btn{display:block;width:100%;text-align:center;border:0;border-radius:13px;background:linear-gradient(135deg,#FF9B20,var(--orange));color:var(--white);padding:15px;font-size:14px;font-weight:900;cursor:pointer;box-shadow:0 9px 20px rgba(245,130,0,.2);transition:.2s}
        #offerDetails .claim-btn:hover{transform:translateY(-2px)}
        #offerDetails .book{display:grid;gap:8px;margin-top:14px}
        #offerDetails .book b{font-size:13px;color:var(--navy)}
        #offerDetails .book-btn{text-align:left;border:1px solid var(--line);border-radius:12px;background:var(--white);color:var(--purple);padding:12px 14px;font-size:12px;font-weight:800;cursor:pointer}
        #offerDetails .book-btn:hover{background:var(--purple-soft)}
        #offerDetails .claim-note{text-align:center;font-size:11px;color:var(--muted);margin:11px 0 0}
        #offerDetails .steps{display:grid;gap:13px;margin-top:20px}
        #offerDetails .step{display:flex;gap:11px;align-items:flex-start}
        #offerDetails .step-num{width:25px;height:25px;border-radius:50%;background:var(--purple-soft);color:var(--purple);font-size:11px;font-weight:900;display:grid;place-items:center;flex:0 0 25px}
        #offerDetails .step b{display:block;font-size:11px;color:var(--navy);margin:2px 0 3px}
        #offerDetails .step small{font-size:10px;color:var(--muted);line-height:1.5}
        #offerDetails .trust{display:flex;align-items:center;gap:12px;background:var(--purple-soft);border-radius:15px;padding:15px;margin-top:18px}
        #offerDetails .trust span{font-size:20px}
        #offerDetails .trust small{font-size:10px;color:var(--muted);line-height:1.5}
        @media(max-width:850px){#offerDetails .content{grid-template-columns:1fr}#offerDetails .claim-card{position:static}#offerDetails .hero{height:270px}}
        @media(max-width:650px){#offerDetails .hero{height:235px;border-radius:20px}#offerDetails .hero-label{left:23px;right:18px;bottom:25px}#offerDetails .hero-label h1{font-size:32px}#offerDetails .offer-main{padding:19px}#offerDetails .offer-main h2{font-size:25px}#offerDetails .detail-list{grid-template-columns:1fr}#offerDetails .claim-card{padding:20px}#offerDetails .business{padding:15px}}
    </style>
@endpush
