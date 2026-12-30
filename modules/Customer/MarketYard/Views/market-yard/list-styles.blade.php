{{-- CSS of `/market-yard`, from the traders listing design. Colours are the site's tokens. --}}
@push('styles')
    <style>
        #traderList .eyebrow{font-size:11px;letter-spacing:1.7px;font-weight:900;color:var(--orange-ink)}
        #traderList .breadcrumb{font-size:12px;color:var(--muted);padding:24px 0}
        #traderList .breadcrumb b{color:var(--purple)}
        #traderList .hero{position:relative;overflow:hidden;border-radius:27px;padding:43px 48px;min-height:260px;background:radial-gradient(circle at 88% 15%,#8059c7 0,transparent 30%),linear-gradient(115deg,var(--navy),#352078 72%,#4b2693);color:var(--white);box-shadow:0 20px 50px #21185826}
        #traderList .hero:after{content:"";position:absolute;width:350px;height:350px;border:1px solid #ffffff26;border-radius:50%;right:6%;top:-95px;box-shadow:0 0 0 42px #ffffff08,0 0 0 84px #ffffff06}
        #traderList .hero-copy{position:relative;z-index:2;max-width:640px}
        #traderList .hero .eyebrow{color:#ffb14d}
        #traderList .hero h1{font-size:clamp(32px,4vw,49px);letter-spacing:-2px;line-height:1.08;margin:12px 0;color:var(--white)}
        #traderList .hero p{font-size:15px;color:#d9daec;line-height:1.7;max-width:600px;margin:0}
        #traderList .hero-art{position:absolute;right:7%;bottom:20px;width:290px;height:205px;z-index:1}
        #traderList .hero-art img{width:100%;height:100%;object-fit:cover;border-radius:22px;border:5px solid #ffffff35;box-shadow:0 18px 38px #090d3044}

        #traderList .search-panel{background:var(--white);border:1px solid var(--line);border-radius:19px;padding:18px;box-shadow:var(--shadow-sm);margin-top:-28px;position:relative;z-index:3}
        #traderList .search-grid{display:grid;grid-template-columns:1.5fr 1fr 1fr auto;gap:10px}
        #traderList .field{margin:0;border:1px solid var(--line);background:var(--surface);border-radius:11px;padding:11px 13px;min-width:0}
        #traderList .field:focus-within{border-color:var(--purple)}
        #traderList .field label{display:block;font-size:10px;color:var(--muted);font-weight:850;letter-spacing:.7px;text-transform:uppercase;margin-bottom:5px}
        #traderList .field :is(input,select){width:100%;height:auto;border:0;border-radius:0;box-shadow:none;outline:0;background:transparent;color:var(--navy);font:inherit;font-size:13px;font-weight:650;padding:0}
        #traderList .search-btn{border:0;border-radius:11px;background:var(--orange);color:var(--navy);font:inherit;font-size:13px;font-weight:900;padding:13px 23px;cursor:pointer}
        #traderList .field-error{display:block;margin-top:8px;font-size:12px;color:var(--red)}

        #traderList .section{padding:39px 0}
        #traderList .browse{padding-bottom:20px}
        #traderList .results{padding-top:15px}
        #traderList .trust-section{padding-top:0}
        #traderList .section-head{display:flex;justify-content:space-between;align-items:end;gap:15px;margin-bottom:19px}
        #traderList .section-head h2{font-size:27px;letter-spacing:-.7px;color:var(--navy);margin:7px 0}
        #traderList .section-head p{font-size:13px;color:var(--muted);margin:0}
        #traderList .link{border:0;background:none;padding:0;font:inherit;font-size:13px;color:var(--purple);font-weight:850;cursor:pointer;white-space:nowrap}
        #traderList .category-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px}
        #traderList .category{display:flex;flex-direction:column;align-items:flex-start;background:var(--white);border:1px solid var(--line);border-radius:15px;padding:15px;text-align:left;font:inherit;cursor:pointer;transition:.2s;min-width:0}
        #traderList .category:hover{transform:translateY(-3px);box-shadow:var(--shadow-sm);border-color:#d7c9f4}
        #traderList .category.active{border-color:var(--purple)}
        #traderList .cat-icon{width:42px;height:42px;border-radius:13px;background:var(--orange-soft);color:var(--orange-ink);display:grid;place-items:center;font-size:21px;margin-bottom:10px;overflow:hidden}
        #traderList .cat-icon img{width:100%;height:100%;object-fit:cover}
        #traderList .category b{display:block;color:var(--navy);font-size:13px;overflow-wrap:anywhere}
        #traderList .category small{display:block;color:var(--muted);font-size:11px;margin-top:4px}

        #traderList .results-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 15px}
        #traderList .results-head h3{font-size:18px;color:var(--navy);margin:0}
        #traderList .results-head span{font-size:12px;color:var(--muted)}
        #traderList .sort{background:var(--white);padding:8px 11px;flex:none}
        #traderList .sort label{margin-bottom:3px}
        #traderList .layout{display:grid;grid-template-columns:235px minmax(0,1fr);gap:20px;align-items:start}
        #traderList .filters{background:var(--white);border:1px solid var(--line);border-radius:17px;padding:18px;position:sticky;top:var(--sticky-top)}
        #traderList .filter-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px}
        #traderList .filter-title b{color:var(--navy);font-size:15px}
        #traderList .filter-title button{border:0;background:none;padding:4px 0;color:var(--purple);font:inherit;font-size:12px;font-weight:800;cursor:pointer}
        #traderList .filter-group{border-top:1px solid var(--line);padding:14px 0}
        #traderList .filter-group:last-child{padding-bottom:0}
        #traderList .filter-group h4{font-size:12px;color:var(--navy);margin:0 0 11px}
        #traderList .check{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--muted);margin:9px 0;overflow-wrap:anywhere;cursor:pointer}
        #traderList .check input{accent-color:var(--purple);flex:none}
        #traderList .markets{max-height:260px;overflow:auto}
        #traderList .filter-group select{width:100%;border:1px solid var(--line);border-radius:9px;padding:9px;font:inherit;font-size:12px;color:var(--ink);background:var(--white)}

        #traderList .supplier-list{display:flex;flex-direction:column;gap:14px;scroll-margin-top:var(--sticky-top)}
        #traderList .supplier{background:var(--white);border:1px solid var(--line);border-radius:18px;padding:17px;display:grid;grid-template-columns:118px minmax(0,1fr) 155px;gap:16px;align-items:center;transition:.2s}
        #traderList .supplier:hover{box-shadow:var(--shadow-sm);transform:translateY(-2px)}
        #traderList .supplier-photo{width:118px;height:118px;border-radius:14px;overflow:hidden;background:var(--purple-soft)}
        #traderList .supplier-photo img{width:100%;height:100%;object-fit:cover}
        #traderList .supplier-name{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        #traderList .supplier-name h3{font-size:16px;color:var(--navy);margin:0;overflow-wrap:anywhere}
        #traderList .verified{background:#e8f7f0;color:var(--green);border-radius:30px;padding:5px 8px;font-size:10px;font-weight:900}
        #traderList .supplier-meta{display:flex;gap:9px;flex-wrap:wrap;margin:8px 0;font-size:11px;color:var(--muted)}
        #traderList .supplier-desc{font-size:12px;color:var(--muted);line-height:1.6;margin:7px 0;overflow-wrap:anywhere}
        #traderList .tags{display:flex;gap:6px;flex-wrap:wrap;margin-top:9px}
        #traderList .tag{background:var(--purple-soft);color:var(--purple);border-radius:20px;padding:6px 9px;font-size:11px;font-weight:750;overflow-wrap:anywhere}
        #traderList .supplier-side{border-left:1px solid var(--line);padding-left:15px}
        #traderList .rating{font-size:12px;color:var(--amber);font-weight:850}
        #traderList .moq{font-size:11px;color:var(--muted);margin:8px 0}
        #traderList .moq b{display:block;color:var(--navy);font-size:13px;margin-top:3px}
        #traderList .supplier-side :is(button,a){display:block;width:100%;border:0;border-radius:9px;padding:10px 8px;font:inherit;font-size:12px;font-weight:850;line-height:1.4;margin-top:7px;text-align:center;cursor:pointer}
        #traderList .contact{background:var(--orange);color:var(--navy)}
        #traderList .profile{background:var(--purple-soft);color:var(--purple)}
        #traderList .no-results{padding:25px;text-align:center;background:var(--white);border:1px solid var(--line);border-radius:15px;color:var(--muted);font-size:13px}
        #traderList .pager{display:flex;justify-content:center;align-items:center;gap:14px;flex-wrap:wrap;margin-top:22px;font-size:13px;color:var(--muted)}
        #traderList .pagebtn{border:1px solid var(--line);border-radius:10px;background:var(--white);color:var(--purple);font:inherit;font-weight:800;padding:9px 14px;cursor:pointer}
        #traderList .pagebtn:disabled{opacity:.45;cursor:default}

        #traderList .trust-strip{display:grid;grid-template-columns:repeat(3,1fr);gap:13px}
        #traderList .trust{background:var(--white);border:1px solid var(--line);border-radius:15px;padding:17px;display:flex;gap:12px;align-items:center}
        #traderList .trust-icon{width:40px;height:40px;flex:none;background:var(--purple-soft);color:var(--purple);border-radius:12px;display:grid;place-items:center;font-size:19px}
        #traderList .trust b{display:block;color:var(--navy);font-size:13px}
        #traderList .trust small{font-size:11px;color:var(--muted)}

        @media(max-width:1000px){
            #traderList .category-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
            #traderList .search-grid{grid-template-columns:1fr 1fr}
            #traderList .supplier{grid-template-columns:95px minmax(0,1fr) 135px}
            #traderList .supplier-photo{width:95px;height:105px}
            #traderList .hero-art{display:none}
        }
        @media(max-width:700px){
            #traderList .hero{padding:27px 22px;min-height:220px}
            #traderList .search-panel{margin-top:-17px;padding:13px}
            #traderList .search-grid,#traderList .layout,#traderList .trust-strip{grid-template-columns:minmax(0,1fr)}
            #traderList .section-head{align-items:flex-start;flex-direction:column}
            #traderList .filters{position:static}
            #traderList .supplier{grid-template-columns:76px minmax(0,1fr);gap:12px;padding:13px}
            #traderList .supplier-photo{width:76px;height:84px}
            #traderList .supplier-side{grid-column:1/-1;border:0;border-top:1px solid var(--line);padding:10px 0 0;display:grid;grid-template-columns:1fr 1fr;gap:8px}
            #traderList .supplier-side :is(.rating,.moq){grid-column:1/-1;margin:0}
            #traderList .supplier-side :is(button,a){margin:0}
        }
        @media(max-width:390px){
            #traderList .category-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            #traderList .results-head{align-items:flex-start;flex-direction:column}
        }
    </style>
@endpush
