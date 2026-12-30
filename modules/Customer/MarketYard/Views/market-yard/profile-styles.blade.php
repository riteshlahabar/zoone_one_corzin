{{-- CSS of a trader's page, from the trader profile design. Colours are the site's tokens. --}}
@push('styles')
    <style>
        @include('customer::store.about-css', ['scope' => '#traderProfile'])
        #traderProfile .eyebrow{font-size:11px;letter-spacing:1.5px;font-weight:900;color:var(--orange-ink)}
        #traderProfile .breadcrumb{font-size:12px;color:var(--muted);padding:24px 0;overflow-wrap:anywhere}
        #traderProfile .breadcrumb b{color:var(--purple)}
        #traderProfile .profile-hero{background:linear-gradient(115deg,var(--navy),#352078 72%,#4b2693);border-radius:25px;overflow:hidden;position:relative;color:var(--white);padding:28px;box-shadow:0 20px 50px #21185826}
        #traderProfile .profile-hero:after{content:"";position:absolute;width:330px;height:330px;border:1px solid #ffffff25;border-radius:50%;right:6%;top:-130px;box-shadow:0 0 0 42px #ffffff08,0 0 0 84px #ffffff06}
        #traderProfile .profile-top{display:flex;gap:20px;align-items:center;position:relative;z-index:2}
        #traderProfile .brand-image{width:116px;height:116px;border-radius:20px;background:var(--white);padding:5px;flex-shrink:0;overflow:hidden}
        #traderProfile .brand-image img{width:100%;height:100%;object-fit:cover;border-radius:15px}
        #traderProfile .profile-info{min-width:0;flex:1}
        #traderProfile .profile-label{font-size:11px;letter-spacing:1.6px;font-weight:900;color:#ffbd6c}
        #traderProfile .profile-info h1{font-size:clamp(25px,3vw,38px);letter-spacing:-1px;margin:7px 0;color:var(--white);overflow-wrap:anywhere}
        #traderProfile .profile-meta{display:flex;align-items:center;gap:7px 13px;flex-wrap:wrap;color:#d8daec;font-size:12px}
        #traderProfile .verified{background:#e6fff2;color:#087d4e;border-radius:30px;padding:6px 10px;font-size:10px;font-weight:900}
        #traderProfile .hero-actions{display:flex;gap:9px;flex-wrap:wrap;margin-top:15px}
        #traderProfile .hero-actions :is(button,a){border:1px solid transparent;border-radius:10px;padding:11px 15px;font:inherit;font-size:12px;font-weight:900;cursor:pointer}
        #traderProfile .btn-orange{background:var(--orange);color:var(--navy)}
        #traderProfile .hero-actions .btn-light{background:#ffffff18;border-color:#ffffff55;color:var(--white)}
        #traderProfile .profile-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:24px;position:relative;z-index:2}
        #traderProfile .stat{background:#ffffff12;border:1px solid #ffffff20;border-radius:13px;padding:12px 14px}
        #traderProfile .stat b{display:block;font-size:18px;color:var(--white)}
        #traderProfile .stat small{font-size:11px;color:#d4d6e9}

        #traderProfile .section{padding:35px 0}
        #traderProfile .about-section{padding-bottom:10px}
        #traderProfile .tabs-section{padding-top:0}
        #traderProfile .about-section+.tabs-section{padding-top:25px}
        #traderProfile .section-head{margin-bottom:18px}
        #traderProfile .section-head h2{font-size:28px;letter-spacing:-.6px;color:var(--navy);margin:6px 0}
        #traderProfile .section-head p{font-size:13px;color:var(--muted);margin:0}
        #traderProfile .main-grid{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:24px;align-items:start}
        #traderProfile .card{background:var(--white);border:1px solid var(--line);border-radius:20px;padding:24px;box-shadow:var(--shadow-sm)}
        #traderProfile .card h2{color:var(--navy);font-size:22px;margin:7px 0 12px;overflow-wrap:anywhere}
        #traderProfile .card h3{font-size:16px;color:var(--navy);margin:0 0 12px}
        #traderProfile .about{font-size:14px;line-height:1.85;color:var(--muted);margin:0;max-width:940px;overflow-wrap:anywhere}
        #traderProfile .quick-info{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:21px}
        #traderProfile .info{display:flex;gap:11px;align-items:center;border:1px solid var(--line);border-radius:14px;padding:13px;background:linear-gradient(135deg,#fff,#fbfaff)}
        #traderProfile .ico{width:34px;height:34px;border-radius:10px;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-size:17px;flex-shrink:0}
        #traderProfile :is(.info,.highlight,.contact-line) b{display:block;color:var(--navy);font-size:12px}
        #traderProfile :is(.info,.highlight,.contact-line) small{display:block;font-size:12px;line-height:1.5;color:var(--muted);overflow-wrap:anywhere}

        #traderProfile .source-highlights{margin-top:18px;padding:19px 20px 17px;border:1px solid var(--line);border-radius:17px;background:linear-gradient(120deg,#fbfaff,#fff 72%);position:relative;overflow:hidden}
        #traderProfile .source-highlights:after{content:"";position:absolute;width:190px;height:190px;border:1px solid #eee9fa;border-radius:50%;right:-65px;top:-100px;box-shadow:0 0 0 24px #f5f1ff}
        #traderProfile .source-highlights-head{display:flex;justify-content:space-between;align-items:center;gap:12px;position:relative;z-index:1}
        #traderProfile .source-highlights-head h3{margin:5px 0 0;font-size:17px}
        #traderProfile .source-note{font-size:11px;font-weight:800;color:var(--purple);background:var(--purple-soft);border-radius:30px;padding:8px 11px}
        #traderProfile .highlight-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:11px;margin-top:16px;position:relative;z-index:1}
        #traderProfile .highlight{display:flex;align-items:center;gap:10px;padding:12px;border:1px solid var(--line);background:var(--white);border-radius:13px}
        #traderProfile .highlight-icon{width:36px;height:36px;display:grid;place-items:center;border-radius:11px;background:var(--orange-soft);font-size:17px;flex-shrink:0}
        #traderProfile .supply-tags{display:flex;gap:7px;flex-wrap:wrap;margin-top:14px;position:relative;z-index:1}
        #traderProfile .supply-tags span{font-size:11px;font-weight:750;color:#5e557e;background:var(--purple-soft);border-radius:30px;padding:6px 10px}

        #traderProfile .side-card{position:sticky;top:var(--sticky-top);background:linear-gradient(180deg,#fff 0%,#fcfbff 100%)}
        #traderProfile .hint{font-size:12px;color:var(--muted);line-height:1.6;margin:-5px 0 0}
        #traderProfile .contact-action{display:block;width:100%;border:1px solid transparent;border-radius:10px;padding:13px;margin-top:8px;font:inherit;font-size:13px;font-weight:900;text-align:center;cursor:pointer}
        #traderProfile .orange{background:var(--orange);color:var(--navy)}
        #traderProfile .purple{background:var(--purple);color:var(--white)}
        #traderProfile .white{background:var(--white);border-color:#ded7ef;color:var(--purple)}
        #traderProfile .divider{height:1px;background:var(--line);margin:16px 0}
        #traderProfile .contact-line{display:flex;gap:10px;align-items:center;margin:12px 0}
        #traderProfile .contact-line:last-child{margin-bottom:0}

        #traderProfile .catalogue-panel{background:var(--white);border:1px solid var(--line);border-radius:15px;padding:12px;margin-bottom:17px;box-shadow:0 6px 18px #191c4806}
        #traderProfile .catalogue-tools{display:flex;gap:9px;align-items:center;flex-wrap:wrap}
        #traderProfile .catalogue-tools :is(input,select){border:1px solid var(--line);border-radius:11px;padding:12px 14px;font:inherit;font-size:13px;color:var(--navy);background:var(--surface)}
        #traderProfile .catalogue-tools input{flex:1;min-width:180px}
        #traderProfile .products{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
        #traderProfile .product{border:1px solid var(--line);border-radius:18px;overflow:hidden;background:var(--white);transition:transform .22s,box-shadow .22s,border-color .22s}
        #traderProfile .product:hover{transform:translateY(-5px);box-shadow:var(--shadow);border-color:#d9d1ef}
        #traderProfile .product img{width:100%;height:178px;object-fit:cover;display:block;background:var(--purple-soft)}
        #traderProfile .product-body{padding:16px}
        #traderProfile .product-body h4{font-size:14px;color:var(--navy);margin:0 0 6px;overflow-wrap:anywhere}
        #traderProfile .product-body p{font-size:12px;color:var(--muted);margin:0 0 11px;overflow-wrap:anywhere}
        #traderProfile .product-price{font-size:15px;color:var(--purple);font-weight:900}
        #traderProfile .product-price small{font-size:11px;color:var(--muted);font-weight:500}
        #traderProfile .product-bottom{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;margin-top:9px}
        #traderProfile .stock{font-size:11px;color:var(--green);font-weight:800}
        #traderProfile .product-bottom button{border:0;border-radius:9px;background:var(--purple-soft);color:var(--purple);padding:9px 13px;font:inherit;font-size:12px;font-weight:850;cursor:pointer}
        #traderProfile .product-bottom button:hover{background:var(--purple);color:var(--white)}
        #traderProfile .empty-products{font-size:13px;color:var(--muted);padding:18px;margin:0}
        #traderProfile .pager{display:flex;justify-content:center;align-items:center;gap:14px;flex-wrap:wrap;margin-top:22px;font-size:13px;color:var(--muted)}
        #traderProfile .pagebtn{border:1px solid var(--line);border-radius:10px;background:var(--white);color:var(--purple);font:inherit;font-weight:800;padding:9px 14px;cursor:pointer}
        #traderProfile .pagebtn:disabled{opacity:.45;cursor:default}

        #traderProfile .tabs{display:flex;gap:22px;border-bottom:1px solid var(--line);overflow:auto}
        #traderProfile .tabs button{border:0;background:none;padding:13px 1px;color:var(--muted);font:inherit;font-size:13px;font-weight:800;white-space:nowrap;border-bottom:2px solid transparent;cursor:pointer}
        #traderProfile .tabs button.active{color:var(--purple);border-color:var(--orange)}
        #traderProfile .tab-content{padding:18px 0 0}
        #traderProfile :is(.tab-content,.openreviews,.rv-item)>p{font-size:13px;line-height:1.75;color:var(--muted);margin:16px 0 0}
        #traderProfile .detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        #traderProfile .detail{border:1px solid var(--line);border-radius:12px;padding:12px;min-width:0}
        #traderProfile .detail small{font-size:11px;color:var(--muted);display:block}
        #traderProfile .detail b{font-size:13px;color:var(--navy);display:block;margin-top:4px;overflow-wrap:anywhere}
        #traderProfile .detail b.ok{color:var(--green)}
        #traderProfile .gallery{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:9px}
        #traderProfile .gallery img{width:100%;height:135px;object-fit:cover;border-radius:12px;display:block}

        @media(max-width:900px){
            #traderProfile .main-grid{grid-template-columns:minmax(0,1fr) 290px}
            #traderProfile .highlight-grid{grid-template-columns:1fr}
            #traderProfile .products{grid-template-columns:repeat(2,minmax(0,1fr))}
            #traderProfile .product img{height:150px}
        }
        @media(max-width:700px){
            #traderProfile .profile-hero{padding:20px}
            #traderProfile .profile-top{align-items:flex-start;flex-wrap:wrap}
            #traderProfile .brand-image{width:86px;height:86px}
            #traderProfile .profile-info{flex-basis:calc(100% - 110px)}
            #traderProfile .profile-stats{grid-template-columns:repeat(2,1fr)}
            #traderProfile .main-grid{grid-template-columns:minmax(0,1fr)}
            #traderProfile .side-card{position:static}
            #traderProfile .source-highlights-head{align-items:flex-start;flex-direction:column}
            #traderProfile .product img{height:125px}
            #traderProfile .card{padding:18px}
            #traderProfile .gallery img{height:100px}
        }
        @media(max-width:390px){
            #traderProfile .products,#traderProfile .quick-info{grid-template-columns:minmax(0,1fr)}
        }
    </style>
@endpush
