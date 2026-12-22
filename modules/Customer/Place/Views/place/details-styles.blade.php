{{-- Page CSS for /places/{id}, scoped to #placeDetails. Tokens only. --}}
@push('styles')
    <style>
        #placeDetails{padding-bottom:48px}
        #placeDetails .gallery{padding:0;display:grid;grid-template-columns:2fr 1fr;grid-template-rows:170px 170px;gap:12px;margin-bottom:24px}
        #placeDetails .gallery img{width:100%;height:100%;object-fit:cover;border-radius:var(--radius-md);background:var(--bg)}
        #placeDetails .gallery .main-img{grid-row:1/3}
        #placeDetails .detail-layout{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:26px;align-items:start}
        #placeDetails .listed{display:inline-block;padding:6px 10px;border-radius:8px;background:rgba(22,134,91,.08);color:var(--green);font-size:10px;font-weight:800;letter-spacing:.4px}
        #placeDetails h1{font-family:var(--font-display);font-size:clamp(28px,3.4vw,40px);letter-spacing:-1.4px;color:var(--navy);margin:10px 0 4px}
        #placeDetails .type{font-size:12px;font-weight:800;color:var(--purple)}
        #placeDetails .chips{display:flex;gap:9px;flex-wrap:wrap;margin:16px 0 22px}
        #placeDetails .chip{padding:8px 12px;border:1px solid var(--line);border-radius:10px;background:var(--white);font-size:12px;font-weight:700;color:var(--muted)}
        #placeDetails .chip.rating{color:var(--orange)}
        #placeDetails .chip.open{color:var(--green)}
        #placeDetails .tabs{display:flex;gap:6px;border-bottom:1px solid var(--line)}
        #placeDetails .tabs button{padding:12px 16px;border:0;border-bottom:2px solid transparent;background:none;color:var(--muted);font-size:13px;font-weight:800}
        #placeDetails .tabs button.active{border-color:var(--purple);color:var(--purple)}
        #placeDetails .tab-body{padding:20px 0}
        #placeDetails .about{margin:0 0 14px;font-size:14px;line-height:1.7;color:var(--muted)}
        #placeDetails .info-list{list-style:none;margin:0;padding:0;border:1px solid var(--line);border-radius:var(--radius-md);background:var(--white)}
        #placeDetails .info-list li{display:flex;justify-content:space-between;gap:16px;padding:13px 16px;border-top:1px solid var(--line);font-size:13px}
        #placeDetails .info-list li:first-child{border-top:0}
        #placeDetails .info-list span{color:var(--muted)}
        #placeDetails .info-list b{color:var(--navy);text-align:right}
        #placeDetails .note{font-size:12px;color:var(--muted)}
        #placeDetails .score{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
        #placeDetails .score b{font-family:var(--font-display);font-size:38px;color:var(--navy)}
        #placeDetails .score span{color:var(--orange);font-size:18px}
        #placeDetails .score small{color:var(--muted);font-size:12px}
        #placeDetails .map-box{height:300px;border:1px solid var(--line);border-radius:var(--radius);overflow:hidden;background:var(--purple-soft)}
        #placeDetails .map-box iframe{width:100%;height:100%;border:0}
        #placeDetails .action-card{position:sticky;top:var(--sticky-top);padding:22px;border:1px solid var(--line);border-radius:var(--radius);background:var(--white);box-shadow:var(--shadow)}
        #placeDetails .action-card h3{font-family:var(--font-display);font-size:18px;color:var(--navy);margin:0 0 6px}
        #placeDetails .status{margin:0 0 16px;font-size:12px;font-weight:700;color:var(--muted)}
        #placeDetails .status.open{color:var(--green)}
        #placeDetails .act{display:block;width:100%;margin-top:9px;padding:12px;border:1px solid var(--line);border-radius:12px;background:var(--white);color:var(--purple);text-align:center;font-size:13px;font-weight:800;transition:.2s}
        #placeDetails .act:hover{background:var(--purple-soft)}
        #placeDetails .act.primary{border-color:var(--purple);background:var(--purple);color:var(--white)}
        #placeDetails .act.primary:hover{background:var(--purple2)}
        #placeDetails .act-row{display:flex;align-items:center;gap:9px;margin-top:9px}
        #placeDetails .act-row .share{margin-top:0;flex:1}
        #placeDetails .related{margin-top:34px}
        #placeDetails .related-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
        #placeDetails .rel{position:relative;display:block;padding-bottom:14px;border:1px solid var(--line);border-radius:18px;background:var(--white);overflow:hidden;box-shadow:var(--shadow-sm);transition:.25s}
        #placeDetails .rel:hover{transform:translateY(-4px);box-shadow:var(--shadow)}
        #placeDetails .rel img{width:100%;height:140px;object-fit:cover;margin-bottom:10px}
        #placeDetails .rel-name{display:block;padding:0 14px;font-family:var(--font-display);font-size:15px;font-weight:700;color:var(--navy)}
        #placeDetails .rel-name:after{content:"";position:absolute;inset:0;border-radius:18px}
        #placeDetails .rel-name:focus-visible{outline:0}
        #placeDetails .rel-name:focus-visible:after{outline:3px solid var(--purple);outline-offset:-3px}
        #placeDetails .rel-directions{position:relative;z-index:1;display:inline-block;margin:6px 6px 0;padding:8px;font-size:12px;font-weight:800;color:var(--purple)}
        #placeDetails .rel-directions:hover{text-decoration:underline}
        #placeDetails .rel span{display:block;padding:3px 14px 0;font-size:12px;color:var(--muted)}
        @media(max-width:950px){
            #placeDetails .detail-layout{grid-template-columns:1fr}
            #placeDetails .action-card{position:static}
            #placeDetails .related-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:600px){
            #placeDetails .gallery{grid-template-columns:1fr;grid-template-rows:220px}
            #placeDetails .gallery img:not(.main-img){display:none}
            #placeDetails .gallery .main-img{grid-row:auto}
            #placeDetails .related-grid{grid-template-columns:1fr}
        }
    </style>
@endpush
