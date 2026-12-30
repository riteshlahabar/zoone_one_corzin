{{-- Page CSS for /petrol-pumps, from the design's petrol pump list. Scoped to #petrolPumps. --}}
@push('styles')
    <style>
        #petrolPumps{padding-bottom:20px}
        #petrolPumps section{padding:0}
        #petrolPumps .hero{position:relative;overflow:hidden;border-radius:27px;padding:43px 48px;min-height:260px;color:var(--white);background:radial-gradient(circle at 88% 15%,#8059c7 0,transparent 30%),linear-gradient(115deg,#111b50,#352078 72%,#4b2693);box-shadow:0 20px 50px #21185826}
        #petrolPumps .hero:after{content:"";position:absolute;width:350px;height:350px;border:1px solid #ffffff26;border-radius:50%;right:6%;top:-95px;box-shadow:0 0 0 42px #ffffff08,0 0 0 84px #ffffff06}
        #petrolPumps .hero-copy{position:relative;z-index:2;max-width:710px}
        #petrolPumps .eyebrow{font-size:11px;letter-spacing:1.7px;font-weight:900;color:#ffb14d}
        #petrolPumps .eyebrow.dark{color:var(--orange)}
        #petrolPumps .hero h1{font-family:var(--font-display);font-size:clamp(35px,4vw,49px);letter-spacing:-2px;line-height:1.08;margin:12px 0}
        #petrolPumps .hero p{font-size:15px;color:#d9daec;line-height:1.7;max-width:600px;margin:0}

        #petrolPumps .search-panel{position:relative;z-index:3;margin-top:-28px;padding:18px;background:var(--white);border:1px solid var(--line);border-radius:19px;box-shadow:var(--shadow)}
        #petrolPumps .search-grid{display:grid;grid-template-columns:1.5fr 1fr 1fr auto;gap:10px}
        #petrolPumps .field{min-width:0;margin:0;padding:11px 13px;border:1px solid #e7e7ef;border-radius:11px;background:#fbfbfd}
        #petrolPumps .field:focus-within{border-color:var(--purple)}
        #petrolPumps .field label{display:block;margin-bottom:5px;font-size:9px;font-weight:850;letter-spacing:.7px;text-transform:uppercase;color:#737a90}
        #petrolPumps .field input,#petrolPumps .field select{width:100%;height:auto;min-height:0;padding:0;border:0;outline:0;background:transparent;color:var(--navy);font:inherit;font-size:12px;font-weight:650}
        #petrolPumps .search-btn{border:0;border-radius:11px;background:var(--orange);color:var(--navy);font-size:12px;font-weight:900;padding:0 23px;cursor:pointer}

        #petrolPumps .explore{padding:39px 0 20px}
        #petrolPumps .results{padding:15px 0 39px}
        #petrolPumps .plan{padding-bottom:39px}
        #petrolPumps .section-head{margin-bottom:19px}
        #petrolPumps .section-head h2{font-family:var(--font-display);font-size:27px;letter-spacing:-.7px;color:var(--navy);margin:7px 0}
        #petrolPumps .section-head p{font-size:13px;color:var(--muted);margin:0}
        #petrolPumps .category-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:12px}
        #petrolPumps .category{padding:15px;border:1px solid var(--line);border-radius:15px;background:var(--white);font:inherit;text-align:left;transition:.2s;cursor:pointer}
        #petrolPumps .category:hover{transform:translateY(-3px);box-shadow:var(--shadow);border-color:#d7c9f4}
        #petrolPumps .cat-icon{display:grid;place-items:center;width:42px;height:42px;margin-bottom:10px;border-radius:13px;background:#fff2e4;font-size:21px}
        #petrolPumps .category b{display:block;color:var(--navy);font-size:12px}
        #petrolPumps .category small{display:block;color:var(--muted);font-size:10px;margin-top:4px}

        #petrolPumps .results-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:27px 0 15px}
        #petrolPumps .results-head h3{font-size:18px;color:var(--navy);margin:0}
        #petrolPumps .results-head span{font-size:11px;color:var(--muted)}
        #petrolPumps .field.sort{padding:8px 11px}
        #petrolPumps .field.sort label{margin:0 0 3px}
        #petrolPumps .field.sort select{font-size:11px}
        #petrolPumps .layout{display:grid;grid-template-columns:235px minmax(0,1fr);gap:20px;align-items:start}
        #petrolPumps .filters{position:sticky;top:var(--sticky-top);max-height:calc(100vh - var(--sticky-top) - 15px);overflow:auto;scrollbar-width:thin;padding:18px;border:1px solid var(--line);border-radius:17px;background:var(--white)}
        #petrolPumps .filter-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px}
        #petrolPumps .filter-title b{color:var(--navy);font-size:15px}
        #petrolPumps .filter-title button{border:0;background:none;color:var(--purple);font-size:10px;font-weight:800;cursor:pointer}
        #petrolPumps .filter-group{border-top:1px solid #f0f0f5;padding:14px 0}
        #petrolPumps .filter-group h4{font-size:11px;color:var(--navy);margin:0 0 11px}
        #petrolPumps .check{display:flex;align-items:flex-start;gap:8px;margin:9px 0;font-size:11px;color:#69718a;overflow-wrap:anywhere;cursor:pointer}
        #petrolPumps .check input{flex-shrink:0;margin:1px 0 0;accent-color:var(--purple)}
        #petrolPumps .muted{font-size:12px;color:var(--muted);line-height:1.6;margin:0}

        #petrolPumps .pump-list{display:flex;flex-direction:column;gap:15px;scroll-margin-top:calc(var(--sticky-top) + 10px)}
        #petrolPumps .results{scroll-margin-top:var(--sticky-top)}
        #petrolPumps .pump{display:grid;grid-template-columns:148px minmax(0,1fr) 172px;gap:17px;align-items:center;padding:17px;border:1px solid var(--line);border-radius:19px;background:var(--white);transition:.2s}
        #petrolPumps .pump:hover{box-shadow:var(--shadow);transform:translateY(-2px)}
        #petrolPumps .pump-photo{position:relative;height:142px;border-radius:14px;overflow:hidden;background:#f0eff6}
        #petrolPumps .pump-photo img{width:100%;height:100%;object-fit:cover}
        #petrolPumps .pump-photo span{position:absolute;left:8px;bottom:8px;padding:5px 8px;border-radius:20px;background:#101943e8;color:var(--white);font-size:9px;font-weight:850}
        #petrolPumps .pump-title{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        #petrolPumps .pump-title h3{font-size:17px;color:var(--navy);margin:0;overflow-wrap:anywhere}
        #petrolPumps .verified{padding:5px 8px;border-radius:30px;background:#e8f7f0;color:#16865c;font-size:9px;font-weight:900}
        #petrolPumps .pump-meta{display:flex;gap:10px;flex-wrap:wrap;margin:9px 0;font-size:10px;color:#69718a}
        #petrolPumps .pump-desc{margin:7px 0;font-size:11px;line-height:1.6;color:#69718a;overflow-wrap:anywhere}
        #petrolPumps .fuel-tags,#petrolPumps .amenities{display:flex;gap:6px;flex-wrap:wrap;margin-top:9px}
        #petrolPumps .fuel{padding:6px 9px;border-radius:20px;background:#fff2e4;color:#9a4e00;font-size:9px;font-weight:850}
        #petrolPumps .amenity{padding:6px 9px;border-radius:20px;background:#f1edfb;color:var(--purple);font-size:9px;font-weight:750}
        #petrolPumps .pump-side{border-left:1px solid #f0f0f5;padding-left:15px}
        #petrolPumps .pump-rating{font-size:11px;color:#9a6300;font-weight:850}
        #petrolPumps .open{display:inline-flex;margin-top:7px;padding:5px 8px;border-radius:30px;background:#e8f7f0;color:#16865c;font-size:9px;font-weight:900}
        #petrolPumps .open.listed{background:#fff2e4;color:#a85a00}
        #petrolPumps .price-line{margin-top:9px;font-size:10px;line-height:1.6;color:#69718a}
        #petrolPumps .price-line b{color:var(--navy);font-size:11px}
        #petrolPumps .pump-side a{display:block;margin-top:8px;padding:10px 8px;border-radius:9px;font-size:10px;font-weight:850;text-align:center}
        #petrolPumps .pump-side .contact{background:var(--orange);color:var(--navy)}
        #petrolPumps .pump-side .profile{background:#f0eaff;color:var(--purple)}
        #petrolPumps .no-results{padding:25px;border:1px solid var(--line);border-radius:15px;background:var(--white);color:var(--muted);font-size:13px;line-height:1.6;text-align:center}
        #petrolPumps .no-results b{color:var(--navy)}

        #petrolPumps .trust-strip{display:grid;grid-template-columns:repeat(3,1fr);gap:13px}
        #petrolPumps .trust{display:flex;gap:12px;align-items:center;padding:17px;border:1px solid var(--line);border-radius:15px;background:var(--white)}
        #petrolPumps .trust-icon{display:grid;place-items:center;flex-shrink:0;width:40px;height:40px;border-radius:12px;background:#f0eaff;color:var(--purple);font-size:19px}
        #petrolPumps .trust b{display:block;color:var(--navy);font-size:12px}
        #petrolPumps .trust small{font-size:10px;color:var(--muted)}

        #petrolPumps .pager{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:20px}
        #petrolPumps .pagebtn{padding:11px 16px;border:1px solid var(--line);border-radius:12px;background:var(--white);color:var(--purple);font-size:12px;font-weight:800;cursor:pointer}
        #petrolPumps .pagebtn[disabled]{opacity:.5;cursor:not-allowed;color:var(--muted)}
        #petrolPumps .pagecount{font-size:12px;color:var(--muted)}
        @include('customer::shell.card-link-css')

        @media(max-width:1000px){
            #petrolPumps .category-grid{grid-template-columns:repeat(3,1fr)}
            #petrolPumps .search-grid{grid-template-columns:1fr 1fr}
            #petrolPumps .search-btn{padding:13px}
            #petrolPumps .pump{grid-template-columns:115px minmax(0,1fr) 145px}
            #petrolPumps .pump-photo{height:125px}
        }
        @media(max-width:700px){
            #petrolPumps .hero{padding:27px 22px;min-height:220px}
            #petrolPumps .hero h1{font-size:32px}
            #petrolPumps .search-panel{margin-top:-17px;padding:13px}
            #petrolPumps .search-grid,#petrolPumps .layout,#petrolPumps .trust-strip{grid-template-columns:minmax(0,1fr)}
            #petrolPumps .filters{position:static;max-height:none}
            #petrolPumps .pump{grid-template-columns:84px minmax(0,1fr);gap:12px;padding:13px}
            #petrolPumps .pump-photo{height:92px}
            #petrolPumps .pump-side{grid-column:1/-1;display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:10px 0 0;border:0;border-top:1px solid #f0f0f5}
            #petrolPumps .pump-side .pump-rating,#petrolPumps .pump-side .open,#petrolPumps .pump-side .price-line{grid-column:1/-1;margin:0;justify-self:start}
            #petrolPumps .pump-side a{margin:0}
        }
        @media(max-width:390px){#petrolPumps .category-grid{grid-template-columns:repeat(2,1fr)}}
    </style>
@endpush
