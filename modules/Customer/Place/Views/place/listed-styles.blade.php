{{-- Page CSS for /places/listed/{id}, from the design's place details page. Scoped to #listedPlace. --}}
@push('styles')
    <style>
        #listedPlace{padding-bottom:48px}
        #listedPlace section{padding:0}
        #listedPlace .hero{position:relative;display:flex;align-items:center;min-height:250px;padding:42px 48px;border-radius:28px;overflow:hidden;color:var(--white);background:radial-gradient(circle at 88% 20%,#7750c7 0,transparent 29%),linear-gradient(115deg,#111b50,#352078 70%,#4c2695);box-shadow:0 22px 55px rgba(34,25,90,.18)}
        #listedPlace .hero:after{content:"";position:absolute;width:360px;height:360px;right:5%;top:-100px;border:1px solid #ffffff25;border-radius:50%;box-shadow:0 0 0 42px #ffffff08,0 0 0 82px #ffffff06}
        #listedPlace .hero-copy{position:relative;z-index:2;max-width:60%}
        #listedPlace .eyebrow{font-size:11px;letter-spacing:1.7px;font-weight:800;color:#ffb14d}
        #listedPlace .eyebrow.dark{color:var(--orange)}
        #listedPlace .hero h1{font-family:var(--font-display);font-size:clamp(34px,4vw,50px);line-height:1.08;letter-spacing:-2px;margin:12px 0}
        #listedPlace .hero p{font-size:16px;line-height:1.65;color:#d8d9eb;margin:0}
        #listedPlace .hero-art{position:absolute;z-index:1;right:7%;bottom:-15px;width:290px;height:210px;transform:rotate(2deg)}
        #listedPlace .hero-art img{width:100%;height:100%;object-fit:cover;border-radius:23px;border:5px solid #ffffff35;box-shadow:0 18px 38px #090d3044}

        #listedPlace .main-grid{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(300px,.75fr);gap:25px;align-items:start;margin-top:28px}
        #listedPlace .gallery{display:grid;grid-template-columns:minmax(0,1fr) 112px;gap:13px}
        #listedPlace .gallery.single{grid-template-columns:1fr}
        #listedPlace .main-photo{height:420px;border-radius:25px;overflow:hidden;background:#f0eef7;box-shadow:0 15px 38px rgba(28,32,75,.1)}
        #listedPlace .main-photo img{width:100%;height:100%;object-fit:cover}
        #listedPlace .thumbs{display:flex;flex-direction:column;gap:10px;max-height:420px;overflow:auto}
        #listedPlace .thumbs button{flex:0 0 94px;border:2px solid transparent;border-radius:15px;overflow:hidden;padding:0;background:#eee;cursor:pointer}
        #listedPlace .thumbs button.active{border-color:var(--orange)}
        #listedPlace .thumbs img{width:100%;height:100%;object-fit:cover;display:block}
        #listedPlace .place-title-row{display:flex;align-items:center;gap:12px;margin:27px 0 8px}
        #listedPlace .place-title-row h2{font-family:var(--font-display);font-size:35px;line-height:1.15;letter-spacing:-1.2px;color:var(--navy);margin:0;overflow-wrap:anywhere}
        #listedPlace .place-type{color:var(--orange);font-size:11px;font-weight:800;letter-spacing:1.5px;text-transform:uppercase}
        #listedPlace .verified{margin-left:auto;background:#e8f7f0;color:#16865c;border-radius:30px;padding:9px 13px;font-size:10px;font-weight:800;letter-spacing:.4px;white-space:nowrap}
        #listedPlace .meta{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0}
        #listedPlace .meta span{background:var(--white);border:1px solid #e9eaf2;border-radius:30px;padding:9px 13px;font-size:12px;color:#68708a}
        #listedPlace .description{font-size:15px;line-height:1.8;color:#68708a;max-width:780px;margin:16px 0 18px;overflow-wrap:anywhere}
        #listedPlace .chips{display:flex;gap:8px;flex-wrap:wrap}
        #listedPlace .chip{background:#f0ebff;color:var(--purple);padding:9px 14px;border-radius:30px;font-size:12px;font-weight:700}

        #listedPlace .action-card{position:sticky;top:var(--sticky-top);border:1px solid #e7e5f0;border-radius:24px;padding:25px;background:var(--white);box-shadow:0 20px 50px rgba(23,25,68,.1)}
        #listedPlace .action-card h3{font-size:21px;letter-spacing:-.4px;color:var(--navy);margin:0 0 5px}
        #listedPlace .muted{font-size:12px;color:var(--muted);line-height:1.6;margin:0}
        #listedPlace .muted.centred{margin-top:15px;text-align:center}
        #listedPlace .status{display:flex;align-items:center;gap:8px;margin:18px 0;padding:14px;border-radius:14px;background:#eaf8f1;color:#16865c;font-size:12px;font-weight:800}
        #listedPlace .status i{width:8px;height:8px;border-radius:50%;background:#20a46b}
        #listedPlace .status span{margin-left:auto;font-weight:600}
        #listedPlace .status.shut{background:#fbeaea;color:#a33}
        #listedPlace .status.shut i{background:#c44}
        #listedPlace .action{display:block;border:1px solid transparent;border-radius:13px;padding:15px;margin-top:9px;font-size:13px;font-weight:800;text-align:center;transition:.2s}
        #listedPlace .action:hover{transform:translateY(-2px);box-shadow:0 9px 20px #1d1b4c14}
        #listedPlace .action.primary{background:var(--purple);color:var(--white)}
        #listedPlace .action.secondary{background:var(--orange);color:var(--white)}
        #listedPlace .action.outline{border-color:var(--line);background:var(--white);color:var(--purple)}
        #listedPlace .contact-row{display:flex;gap:9px;margin-top:13px}
        #listedPlace .contact-row button{flex:1;border:1px solid var(--line);border-radius:12px;padding:12px;background:var(--white);color:var(--navy);font-size:11px;font-weight:800;cursor:pointer}
        #listedPlace .contact-row button:hover{background:#f8f5ff;border-color:#cfc2ef}

        #listedPlace .content-grid{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:34px;margin-top:34px;align-items:start}
        #listedPlace .tabs{display:flex;gap:30px;border-bottom:1px solid #e5e6ee;overflow:auto}
        #listedPlace .tabs button{border:0;border-bottom:2px solid transparent;background:none;padding:16px 3px;color:#737b94;font-size:14px;font-weight:700;white-space:nowrap;cursor:pointer}
        #listedPlace .tabs button.active{color:var(--purple);border-color:var(--orange)}
        #listedPlace .tab-content{padding:27px 0}
        #listedPlace .tab-content h3{font-size:22px;letter-spacing:-.5px;color:var(--navy);margin:0 0 14px}
        #listedPlace .tab-content p{font-size:14px;line-height:1.8;color:#68708a}
        #listedPlace .tab-content .about{margin:0 0 24px;white-space:pre-line;overflow-wrap:anywhere}
        #listedPlace .info-list{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        #listedPlace .info-item{display:flex;gap:10px;align-items:center;min-width:0;border:1px solid var(--line);border-radius:17px;padding:16px;background:var(--white);box-shadow:0 5px 18px rgba(28,31,70,.035)}
        #listedPlace .info-item.hours{justify-content:space-between}
        #listedPlace .info-item.today{border-color:var(--purple)}
        #listedPlace .info-icon{display:grid;place-items:center;flex-shrink:0;width:42px;height:42px;border-radius:13px;background:#f0eaff;color:var(--purple)}
        #listedPlace .info-item>div{min-width:0}
        #listedPlace .info-item b{display:block;color:var(--navy);font-size:13px}
        #listedPlace .info-item small{color:var(--muted);font-size:12px;overflow-wrap:anywhere}
        #listedPlace .side-card{border:1px solid var(--line);border-radius:17px;padding:18px;background:var(--white);box-shadow:0 8px 25px rgba(25,28,72,.045)}
        #listedPlace .side-card h3{color:var(--navy);font-size:15px;margin:0 0 13px}
        #listedPlace .map-box{border:1px solid var(--line);border-radius:18px;overflow:hidden}
        #listedPlace .map-caption{padding:12px 14px;font-size:11px;color:var(--muted)}

        #listedPlace .related-section{margin-top:34px}
        #listedPlace .related-head{display:flex;justify-content:space-between;align-items:flex-end;gap:14px;flex-wrap:wrap;margin-bottom:18px}
        #listedPlace .related-head h2{font-family:var(--font-display);font-size:28px;color:var(--navy);margin:6px 0 0}
        #listedPlace .related-head a{color:var(--purple);font-size:13px;font-weight:800}
        #listedPlace .related{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
        #listedPlace .related-card{border:1px solid #e8e9f0;border-radius:20px;overflow:hidden;background:var(--white);box-shadow:0 7px 22px rgba(24,28,68,.04);transition:.2s}
        #listedPlace .related-card:hover{transform:translateY(-4px);box-shadow:var(--shadow)}
        #listedPlace .related-card img{width:100%;height:165px;object-fit:cover;display:block}
        #listedPlace .related-card div{padding:16px}
        #listedPlace .related-card b{display:block;color:var(--navy);font-size:15px;margin-bottom:5px}
        #listedPlace .related-card small{color:var(--muted);font-size:12px}

        @media(max-width:1050px){
            #listedPlace .main-grid,#listedPlace .content-grid{grid-template-columns:1fr}
            #listedPlace .action-card{position:static}
            #listedPlace .main-photo,#listedPlace .thumbs{max-height:360px}
        }
        @media(max-width:720px){
            #listedPlace .hero{min-height:220px;padding:28px 23px;border-radius:21px}
            #listedPlace .hero-copy{max-width:100%}
            #listedPlace .hero-art{display:none}
            #listedPlace .gallery{grid-template-columns:1fr}
            #listedPlace .main-photo{height:280px;border-radius:20px}
            #listedPlace .thumbs{flex-direction:row}
            #listedPlace .thumbs button{flex:0 0 88px;height:70px}
            #listedPlace .place-title-row{align-items:flex-start;flex-wrap:wrap}
            #listedPlace .place-title-row h2{font-size:29px}
            #listedPlace .verified{margin-left:0}
            #listedPlace .info-list{grid-template-columns:1fr}
            #listedPlace .related{grid-template-columns:1fr 1fr}
            #listedPlace .related-card img{height:120px}
        }
    </style>
@endpush
