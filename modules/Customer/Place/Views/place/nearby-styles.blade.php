{{-- Page CSS for /places, scoped to #nearbyPlaces. Tokens only. --}}
@push('styles')
    <style>
        #nearbyPlaces .hero{position:relative;display:flex;align-items:center;min-height:280px;padding:44px 52px;border-radius:30px;overflow:hidden;color:var(--white);background:radial-gradient(circle at 85% 10%,#7657C5 0,transparent 34%),linear-gradient(112deg,var(--navy) 0%,#2C1D73 65%,#4A2695 100%);box-shadow:0 24px 55px rgba(33,25,91,.18)}
        #nearbyPlaces .hero:after{content:"";position:absolute;width:360px;height:360px;right:6%;top:-110px;border:1px solid rgba(255,255,255,.15);border-radius:50%;box-shadow:0 0 0 42px rgba(255,255,255,.03),0 0 0 82px rgba(255,255,255,.02)}
        #nearbyPlaces .hero-copy{position:relative;z-index:2;max-width:620px}
        #nearbyPlaces .eyebrow{font-size:11px;font-weight:800;letter-spacing:1.8px;color:#FFB14D}
        #nearbyPlaces .hero h1{font-family:var(--font-display);font-size:clamp(32px,4.2vw,50px);line-height:1.05;letter-spacing:-2px;margin:13px 0}
        #nearbyPlaces .hero p{font-size:15px;line-height:1.7;color:#D8D9EB;max-width:540px;margin:0 0 22px}
        #nearbyPlaces .herofield{position:relative;z-index:3;max-width:540px;margin:0}
        #nearbyPlaces .herosearch{display:flex;align-items:center;gap:10px;background:var(--white);padding:7px;border-radius:16px;box-shadow:0 12px 28px rgba(8,13,48,.25)}
        #nearbyPlaces .herosearch input{flex:1;min-width:0;height:44px;border:0;outline:0;background:transparent;padding:0 12px;font-size:14px;color:var(--ink)}
        #nearbyPlaces .herohint{font-size:12px;font-weight:700;color:var(--purple);padding-right:10px}

        #nearbyPlaces .location-strip{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin:22px 0 18px;padding:15px 20px;border:1px solid var(--line);border-radius:var(--radius-md);background:var(--white);font-size:13px;color:var(--muted);box-shadow:var(--shadow-sm)}
        #nearbyPlaces .location-strip b{color:var(--navy)}
        #nearbyPlaces .location-strip small{font-size:12px;color:var(--orange)}

        #nearbyPlaces .essentials{display:flex;align-items:center;gap:9px;flex-wrap:wrap;margin:0 0 18px;font-size:12px}
        #nearbyPlaces .essentials b{color:var(--navy);margin-right:4px}
        #nearbyPlaces .essentials a{display:flex;align-items:center;gap:6px;padding:8px 12px;border:1px solid var(--line);border-radius:999px;background:var(--white);color:var(--purple);font-weight:700;transition:.2s}
        #nearbyPlaces .essentials a:hover{background:var(--purple-soft)}
        #nearbyPlaces .categories{display:flex;gap:11px;overflow:auto;padding:2px 1px 14px}
        #nearbyPlaces .cat{flex:0 0 auto;display:flex;align-items:center;gap:9px;padding:12px 17px;border:1px solid var(--line);border-radius:16px;background:var(--white);color:var(--muted);font-size:13px;font-weight:700;box-shadow:var(--shadow-sm);transition:.2s}
        #nearbyPlaces .cat span{display:grid;place-items:center;width:32px;height:32px;border-radius:11px;background:var(--purple-soft);font-size:15px}
        #nearbyPlaces .cat:hover,#nearbyPlaces .cat.active{border-color:var(--purple2);background:var(--purple-soft);color:var(--purple);transform:translateY(-2px)}

        #nearbyPlaces .main-layout{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:24px;align-items:start}
        #nearbyPlaces .map-panel{position:sticky;top:105px;height:560px;border:1px solid var(--line);border-radius:var(--radius);overflow:hidden;background:var(--purple-soft);box-shadow:var(--shadow-sm)}
        #nearbyPlaces .map-panel iframe{width:100%;height:100%;border:0}
        #nearbyPlaces .map-empty{display:grid;place-content:center;height:100%;padding:30px;text-align:center;font-size:13px;color:var(--muted)}
        #nearbyPlaces .map-empty b{display:block;font-family:var(--font-display);font-size:17px;color:var(--navy);margin-bottom:6px}

        #nearbyPlaces .toolbar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:14px 16px;border:1px solid var(--line);border-radius:var(--radius-md);background:var(--white);box-shadow:var(--shadow-sm)}
        #nearbyPlaces .toolbar .field{margin:0;min-width:160px}
        #nearbyPlaces .toolbar select{height:40px;font-size:13px;color:var(--muted)}
        #nearbyPlaces .check{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted)}
        #nearbyPlaces .check input{width:15px;height:15px;accent-color:var(--purple)}
        #nearbyPlaces .clear{margin-left:auto;border:0;background:none;padding:0;color:var(--purple);font-size:12px;font-weight:800}
        #nearbyPlaces .count{margin:15px 0;font-size:13px;color:var(--muted)}

        #nearbyPlaces .places{display:grid;gap:16px}
        #nearbyPlaces .place{display:grid;grid-template-columns:170px minmax(0,1fr);border:1px solid var(--line);border-radius:20px;background:var(--white);overflow:hidden;box-shadow:var(--shadow-sm);transition:.25s}
        #nearbyPlaces .place:hover{transform:translateY(-4px);box-shadow:var(--shadow)}
        #nearbyPlaces .place-img{position:relative;min-height:150px;background:var(--bg)}
        #nearbyPlaces .place-img img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
        #nearbyPlaces .badge{position:absolute;top:10px;left:10px;padding:6px 9px;border-radius:8px;background:var(--white);color:var(--green);font-size:10px;font-weight:800;letter-spacing:.3px}
        #nearbyPlaces .place-body{padding:17px 18px}
        #nearbyPlaces .place-body h3{font-family:var(--font-display);font-size:16px;letter-spacing:-.3px;color:var(--navy);margin:0 0 4px}
        #nearbyPlaces .type{font-size:11px;font-weight:800;color:var(--purple)}
        #nearbyPlaces .place-meta{display:flex;gap:7px;flex-wrap:wrap;margin:10px 0 14px;font-size:12px;color:var(--muted)}
        #nearbyPlaces .place-meta .rating{color:var(--orange);font-weight:800}
        #nearbyPlaces .place-actions{display:flex;gap:9px}
        #nearbyPlaces .place-actions a{padding:10px 14px;border-radius:11px;font-size:12px;font-weight:800;transition:.2s}
        #nearbyPlaces .place-actions .ghost{border:1px solid var(--line);color:var(--purple)}
        #nearbyPlaces .place-actions .ghost:hover{background:var(--purple-soft)}
        #nearbyPlaces .place-actions .solid{background:var(--purple);color:var(--white)}
        #nearbyPlaces .place-actions .solid:hover{background:var(--purple2)}

        #nearbyPlaces .empty{padding:45px;text-align:center;border:1px dashed var(--line);border-radius:var(--radius-md);background:var(--white);color:var(--muted);font-size:13px}
        #nearbyPlaces .empty b{display:block;color:var(--navy);margin-bottom:7px}
        #nearbyPlaces .pager{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:20px}
        #nearbyPlaces .pagebtn{padding:11px 16px;border:1px solid var(--line);border-radius:12px;background:var(--white);color:var(--purple);font-size:12px;font-weight:800}
        #nearbyPlaces .pagebtn[disabled]{opacity:.5;cursor:not-allowed;color:var(--muted)}
        #nearbyPlaces .pagecount{font-size:12px;color:var(--muted)}

        #nearbyPlaces .trust{display:flex;align-items:center;justify-content:space-between;gap:18px;margin:30px 0 0;padding:25px 28px;border-radius:var(--radius);background:linear-gradient(100deg,var(--purple-soft),var(--orange-soft));box-shadow:var(--shadow-sm)}
        #nearbyPlaces .trust h3{font-family:var(--font-display);font-size:20px;color:var(--navy);margin:0 0 5px}
        #nearbyPlaces .trust p{margin:0;font-size:13px;color:var(--muted)}
        #nearbyPlaces .trust a{padding:14px 18px;border-radius:12px;background:var(--orange);color:var(--white);font-size:12px;font-weight:800;white-space:nowrap}

        @media(max-width:950px){
            #nearbyPlaces .main-layout{grid-template-columns:1fr}
            #nearbyPlaces .map-panel{position:static;height:300px}
        }
        @media(max-width:760px){
            #nearbyPlaces .hero{min-height:240px;padding:30px 23px;border-radius:var(--radius)}
            #nearbyPlaces .hero h1{font-size:32px}
            #nearbyPlaces .place{grid-template-columns:1fr}
            #nearbyPlaces .place-img{min-height:160px}
            #nearbyPlaces .toolbar .field{min-width:0;flex:1}
            #nearbyPlaces .trust{flex-direction:column;align-items:flex-start}
            #nearbyPlaces .pager{justify-content:center}
        }
    </style>
@endpush
