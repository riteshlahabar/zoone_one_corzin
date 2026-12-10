{{-- Page CSS for /offers, from zoone_one_offers_deals.html, scoped to #offersDeals.
     Shared primitives (.breadcrumb, .sectionhead, .kicker, .field) come from chrome.css. --}}
@push('styles')
    <style>
        #offersDeals .hero{position:relative;display:flex;align-items:center;min-height:300px;padding:45px 48px;border-radius:28px;overflow:hidden;color:var(--white);background:radial-gradient(circle at 86% 10%,#7653C7 0,transparent 28%),linear-gradient(112deg,var(--navy) 0%,#2B1C70 64%,#4B2698 100%);box-shadow:0 20px 45px rgba(33,25,91,.16)}
        #offersDeals .hero:after{content:"";position:absolute;width:380px;height:380px;border:1px solid rgba(255,255,255,.15);border-radius:50%;right:8%;top:-100px;box-shadow:0 0 0 42px rgba(255,255,255,.03),0 0 0 82px rgba(255,255,255,.02)}
        #offersDeals .hero-copy{position:relative;z-index:2;max-width:620px}
        #offersDeals .eyebrow{font-size:11px;letter-spacing:1.8px;font-weight:800;color:#FFB14D}
        #offersDeals .hero h1{font-family:var(--font-display);font-size:clamp(36px,4.2vw,54px);line-height:1.04;letter-spacing:-2px;margin:13px 0}
        #offersDeals .hero p{font-size:15px;color:#D8D9EB;max-width:520px;line-height:1.7;margin:0 0 23px}
        #offersDeals .herofield{position:relative;z-index:3;max-width:510px;margin:0}
        #offersDeals .herosearch{display:flex;align-items:center;background:var(--white);padding:6px;border-radius:14px;box-shadow:0 12px 28px rgba(8,13,48,.25)}
        #offersDeals .herosearch input{flex:1;min-width:0;height:42px;border:0;outline:0;background:transparent;padding:0 14px;color:var(--ink);font-size:13px}
        #offersDeals .herohint{font-size:12px;font-weight:700;color:var(--purple);padding-right:10px}
        #offersDeals .hero-art{position:absolute;right:8%;bottom:0;width:340px;height:250px;z-index:1}
        #offersDeals .hero-art img{width:100%;height:100%;object-fit:cover;border-radius:22px 22px 0 0;border:4px solid rgba(255,255,255,.15);box-shadow:0 18px 38px rgba(9,13,48,.27)}

        #offersDeals .quick-cats{display:flex;gap:11px;overflow:auto;padding:3px 1px 12px}
        #offersDeals .cat{flex:0 0 auto;border:1px solid var(--line);background:var(--white);border-radius:15px;padding:13px 18px;display:flex;align-items:center;gap:9px;color:var(--muted);font-size:12px;font-weight:750;cursor:pointer;transition:.2s}
        #offersDeals .cat .ico{width:31px;height:31px;border-radius:10px;background:var(--purple-soft);display:grid;place-items:center;font-size:16px}
        #offersDeals .cat img.ico{display:block;object-fit:cover}
        #offersDeals .cat.active,#offersDeals .cat:hover{border-color:var(--purple2);background:var(--purple-soft);color:var(--purple);transform:translateY(-2px)}

        #offersDeals .feature-strip{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:28px 0}
        #offersDeals .feature{display:flex;align-items:center;gap:13px;background:var(--white);border:1px solid var(--line);border-radius:17px;padding:17px}
        #offersDeals .feature-icon{width:43px;height:43px;flex:0 0 43px;border-radius:13px;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-size:20px}
        #offersDeals .feature b{display:block;color:var(--navy);font-size:12px;margin-bottom:4px}
        #offersDeals .feature small{color:var(--muted);font-size:11px;line-height:1.4}

        #offersDeals .toolbar{display:flex;align-items:center;justify-content:space-between;gap:15px;margin:12px 0 20px;flex-wrap:wrap}
        #offersDeals .filters{display:flex;gap:8px;flex-wrap:wrap}
        #offersDeals .filter{border:1px solid var(--line);background:var(--white);border-radius:30px;padding:9px 14px;font-size:11px;font-weight:750;color:var(--muted);cursor:pointer}
        #offersDeals .filter.active,#offersDeals .filter:hover{background:var(--purple-soft);border-color:var(--purple2);color:var(--purple)}
        #offersDeals .sortfield{margin:0;min-width:220px}
        #offersDeals .sortfield select{height:42px;font-size:12px;color:var(--muted)}

        #offersDeals .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
        #offersDeals .deal{background:var(--white);border:1px solid var(--line);border-radius:21px;overflow:hidden;box-shadow:var(--shadow-sm);transition:.25s;position:relative}
        #offersDeals .deal:hover{transform:translateY(-5px);box-shadow:var(--shadow)}
        #offersDeals .deal-img{height:190px;position:relative;overflow:hidden;background:var(--bg)}
        #offersDeals .deal-img img{width:100%;height:100%;object-fit:cover;transition:.4s}
        #offersDeals .deal:hover .deal-img img{transform:scale(1.05)}
        #offersDeals .discount{position:absolute;left:14px;top:14px;background:var(--orange);color:var(--white);border-radius:9px;padding:8px 11px;font-size:12px;font-weight:900;box-shadow:0 5px 14px rgba(140,71,0,.27)}
        #offersDeals .deal-body{padding:17px}
        #offersDeals .deal-type{font-size:10px;color:var(--purple);font-weight:900;letter-spacing:1px;text-transform:uppercase;min-height:12px}
        #offersDeals .deal h3{font-family:var(--font-display);font-size:17px;color:var(--navy);margin:8px 0 5px;letter-spacing:-.3px}
        #offersDeals .deal-desc{font-size:12px;color:var(--muted);line-height:1.55;min-height:37px}
        #offersDeals .merchant{display:flex;align-items:center;gap:8px;margin:14px 0;padding-top:12px;border-top:1px solid var(--line);font-size:11px;color:var(--muted)}
        #offersDeals .merchant img,#offersDeals .merchant .initial{width:27px;height:27px;border-radius:50%;object-fit:cover;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-weight:900;font-size:12px}
        #offersDeals .deal-bottom{display:flex;align-items:center;justify-content:space-between;gap:10px}
        #offersDeals .terms-line{display:grid;gap:3px;font-size:11px;color:var(--muted)}
        #offersDeals .terms-line b{color:var(--navy)}
        #offersDeals .claim{border-radius:10px;background:var(--purple);color:var(--white);font-size:11px;font-weight:850;padding:11px 14px;white-space:nowrap}
        #offersDeals .claim:hover{background:var(--purple2)}
        #offersDeals .expiry{font-size:10px;color:var(--muted);margin-top:12px}
        #offersDeals .expiry b{color:#D66C00}

        #offersDeals .empty{text-align:center;padding:45px;background:var(--white);border:1px dashed var(--line);border-radius:18px;color:var(--muted);font-size:13px}
        #offersDeals .empty b{display:block;color:var(--navy);margin-bottom:7px}
        #offersDeals .pager{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:22px}
        #offersDeals .pagebtn{padding:11px 16px;border:1px solid var(--line);border-radius:12px;background:var(--white);color:var(--purple);font-size:12px;font-weight:800}
        #offersDeals .pagebtn[disabled]{opacity:.5;cursor:not-allowed;color:var(--muted)}
        #offersDeals .pagecount{font-size:12px;color:var(--muted)}

        @media(max-width:950px){#offersDeals .hero-art{right:3%;width:270px;height:220px}#offersDeals .hero-copy{max-width:60%}#offersDeals .grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:700px){
            #offersDeals .hero{min-height:275px;padding:29px 23px;border-radius:21px}
            #offersDeals .hero-copy{max-width:100%}
            #offersDeals .hero h1{font-size:37px}
            #offersDeals .hero-art{opacity:.22;right:-40px;width:230px;height:180px}
            #offersDeals .grid{grid-template-columns:1fr;gap:14px}
            #offersDeals .feature-strip{grid-template-columns:1fr;gap:9px;margin:20px 0}
            #offersDeals .pager{justify-content:center}
        }
    </style>
@endpush
