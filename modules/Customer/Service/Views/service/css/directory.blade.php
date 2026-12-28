#serviceDirectory .location{border:1px solid var(--line);border-radius:12px;padding:10px 13px;font-size:12px;color:var(--navy)}
#serviceDirectory .circle{width:40px;height:40px;border:1px solid var(--line);border-radius:50%;display:grid;place-items:center;color:var(--purple);font-size:17px}
#serviceDirectory .menu{display:none}
#serviceDirectory .hero{border-radius:26px;overflow:hidden;position:relative;background:linear-gradient(112deg,#111b50 0%,#2b1c70 64%,#4b2698 100%);color:#fff;min-height:290px;display:flex;align-items:center;padding:40px 48px;box-shadow:0 20px 45px rgba(33,25,91,.18)}
#serviceDirectory .hero:after{content:"";position:absolute;width:430px;height:430px;border:1px solid #ffffff25;border-radius:50%;right:4%;top:-90px;box-shadow:0 0 0 48px #ffffff08,0 0 0 100px #ffffff06}
#serviceDirectory .hero-copy{position:relative;z-index:2;max-width:650px}
#serviceDirectory .eyebrow{font-size:11px;letter-spacing:1.7px;font-weight:850;color:#ffb14d}
#serviceDirectory .hero h1{font-size:clamp(32px,4vw,48px);line-height:1.08;letter-spacing:-1.7px;margin:13px 0}
#serviceDirectory .hero p{font-size:16px;color:#d8d9eb;max-width:570px;line-height:1.65;margin:0 0 23px}
#serviceDirectory .searchbar{display:flex;max-width:610px;background:#fff;padding:6px;border-radius:14px;box-shadow:0 10px 28px #0a0e3033}
#serviceDirectory .searchbar input{border:0;outline:0;min-width:0;flex:1;padding:12px 14px;color:var(--navy)}
#serviceDirectory .searchbar button,#serviceDirectory .btn{border:0;background:var(--orange);color:var(--navy);font-weight:800;border-radius:10px;padding:13px 20px;cursor:pointer}
#serviceDirectory .hero-art{position:absolute;right:8%;bottom:-30px;width:290px;height:250px;z-index:1}
#serviceDirectory .hero-art .orb{position:absolute;border-radius:50%;background:linear-gradient(135deg,#ffad42,#f58200);width:190px;height:190px;right:20px;top:15px;box-shadow:0 22px 50px #080b2a55}
#serviceDirectory .hero-art .orb:before{content:"✦";position:absolute;font-size:92px;color:#fff;left:52px;top:37px;text-shadow:0 8px 20px #7d3d0080}
#serviceDirectory .hero-art .float{position:absolute;background:#fff;color:var(--navy);border-radius:14px;padding:13px 16px;box-shadow:var(--shadow);font-size:12px;font-weight:800}
#serviceDirectory .float.one{top:18px;left:0}
#serviceDirectory .float.two{right:-10px;bottom:35px}
#serviceDirectory .section{padding:48px 0}
#serviceDirectory .section-head{display:flex;justify-content:space-between;align-items:end;gap:20px;margin-bottom:22px}
#serviceDirectory .kicker{font-size:10px;letter-spacing:1.6px;color:var(--orange);font-weight:850}
#serviceDirectory .section h2{font-size:clamp(27px,3vw,36px);letter-spacing:-1px;color:var(--navy);margin:7px 0}
#serviceDirectory .section-head p{margin:0;color:var(--muted);font-size:15px;line-height:1.6}
#serviceDirectory .viewall{color:var(--purple);font-size:13px;font-weight:800;white-space:nowrap}
#serviceDirectory .category-row{display:grid;grid-template-columns:repeat(8,1fr);gap:13px}
#serviceDirectory .cat{border:1px solid var(--line);border-radius:17px;padding:17px 10px;text-align:center;transition:.22s;background:#fff}
#serviceDirectory .cat:hover{transform:translateY(-4px);box-shadow:var(--shadow);border-color:#d9cef3}
#serviceDirectory .cat-icon{width:54px;height:54px;border-radius:17px;margin:0 auto 11px;display:block;object-fit:cover;background:#f0eaff}
#serviceDirectory .cat:nth-child(3n+1) .cat-icon{background:#fff0df;color:#e97800}
#serviceDirectory .cat:nth-child(3n) .cat-icon{background:#eaf0ff;color:#29469a}
#serviceDirectory .cat b{display:block;font-size:12px;color:var(--navy);line-height:1.35}
#serviceDirectory .content-layout{display:grid;grid-template-columns:245px 1fr;gap:26px;align-items:start}
#serviceDirectory .filters{border:1px solid var(--line);border-radius:18px;padding:20px;background:#fff;position:sticky;top:var(--sticky-top)}
#serviceDirectory .filter-head{display:flex;justify-content:space-between;align-items:center;padding-bottom:16px;border-bottom:1px solid var(--line)}
#serviceDirectory .filter-head b{color:var(--navy);font-size:16px}
#serviceDirectory .clear{color:var(--purple);font-size:12px;font-weight:700}
#serviceDirectory .filter-group{padding:17px 0;border-bottom:1px solid var(--line)}
#serviceDirectory .filter-group:last-child{border:0}
#serviceDirectory .filter-group h4{font-size:13px;color:var(--navy);margin:0 0 12px}
#serviceDirectory .filter-group label{display:flex;align-items:center;gap:9px;font-size:12px;color:#626a82;margin:10px 0}
#serviceDirectory .filter-group input{accent-color:var(--purple)}
#serviceDirectory .price-inputs{display:flex;gap:8px}
#serviceDirectory .price-inputs input{width:50%;min-width:0;border:1px solid var(--line);border-radius:8px;padding:9px;font-size:12px}
#serviceDirectory .results-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:17px;gap:15px}
#serviceDirectory .results-top strong{font-size:15px;color:var(--navy)}
#serviceDirectory .results-top span{font-size:12px;color:var(--muted)}
#serviceDirectory .sort{border:1px solid var(--line);border-radius:10px;padding:10px 12px;background:#fff;color:#555d76;font-size:12px}
#serviceDirectory .providers{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:17px}
#serviceDirectory .provider{display:flex;flex-direction:column;border:1px solid var(--line);border-radius:18px;overflow:hidden;background:#fff;transition:.22s;position:relative}
#serviceDirectory .provider:hover{transform:translateY(-5px);box-shadow:var(--shadow);border-color:#ddd2f2}
#serviceDirectory .provider-img{height:165px;position:relative;background:#eee}
#serviceDirectory .provider-img img{width:100%;height:100%;object-fit:cover;display:block}
#serviceDirectory .tag{position:absolute;top:12px;left:12px;background:#fff;color:var(--purple);padding:6px 9px;border-radius:7px;font-size:10px;font-weight:800}
#serviceDirectory .heart{position:absolute;right:12px;top:12px;border:0;background:#fff;width:33px;height:33px;border-radius:50%;font-size:17px;color:#6e7290;cursor:pointer}
#serviceDirectory .provider-body{flex:1;display:flex;flex-direction:column;padding:15px}
#serviceDirectory .provider-type{font-size:10px;letter-spacing:1px;text-transform:uppercase;color:var(--orange);font-weight:850}
#serviceDirectory .provider h3{font-size:16px;color:var(--navy);margin:6px 0}
#serviceDirectory .provider-meta{display:flex;gap:10px;flex-wrap:wrap;color:#737b94;font-size:11px;margin:8px 0}
#serviceDirectory .rating{color:#e58a00;font-weight:800}
/* At the bottom, so the last line of one row of cards is level. */
#serviceDirectory .provider-foot{border-top:1px solid #f0eff5;margin-top:auto;padding-top:12px;display:flex;justify-content:space-between;align-items:center}
#serviceDirectory .provider-foot .price{font-size:12px;color:#747b91}
#serviceDirectory .provider-foot .price b{font-size:17px;color:var(--navy)}
#serviceDirectory .book{border:0;background:#f1eaff;color:var(--purple);border-radius:9px;padding:9px 12px;font-size:11px;font-weight:850;cursor:pointer}
#serviceDirectory .book:hover{background:var(--purple);color:white}
#serviceDirectory .provider-directions{align-self:flex-start;margin-top:8px;padding:8px 0;font-size:12px;font-weight:800;color:var(--purple)}
#serviceDirectory .provider-directions:hover{text-decoration:underline}
#serviceDirectory .trust{margin:10px 0 48px;border-radius:20px;padding:24px 28px;background:#f7f5fc;display:flex;align-items:center;justify-content:space-between;gap:20px}
#serviceDirectory .trust h3{margin:0 0 5px;color:var(--navy);font-size:20px}
#serviceDirectory .trust p{margin:0;color:var(--muted);font-size:13px}
#serviceDirectory .trust .btn{white-space:nowrap}
@media(max-width:1000px){
    #serviceDirectory .category-row{grid-template-columns:repeat(4,1fr)}
    #serviceDirectory .providers{grid-template-columns:repeat(2,1fr)}
    #serviceDirectory .hero-art{right:1%;opacity:.65}
    #serviceDirectory .hero-art .float{display:none}
}
@media(max-width:720px){
    #serviceDirectory .menu{display:grid}
    #serviceDirectory .hero{padding:30px 24px;min-height:320px}
    #serviceDirectory .hero-art{right:-65px;bottom:-50px;opacity:.22}
    #serviceDirectory .hero-copy{max-width:100%}
    #serviceDirectory .hero p{font-size:14px}
    #serviceDirectory .searchbar{position:relative;z-index:3;flex-wrap:wrap}
    #serviceDirectory .searchbar input{flex:1 1 100%}
    #serviceDirectory .searchbar button{flex:1}
    #serviceDirectory .section{padding:36px 0}
    #serviceDirectory .section-head{align-items:flex-start;flex-direction:column}
    #serviceDirectory .category-row{grid-template-columns:repeat(4,1fr);gap:9px}
    #serviceDirectory .cat{padding:13px 6px}
    #serviceDirectory .cat-icon{width:45px;height:45px;font-size:21px}
    #serviceDirectory .cat b{font-size:10px}
    #serviceDirectory .content-layout{grid-template-columns:1fr}
    #serviceDirectory .filters{position:static;display:grid;grid-template-columns:repeat(2,1fr);gap:0 15px}
    #serviceDirectory .filter-head{grid-column:1/-1}
    #serviceDirectory .filter-group:nth-last-child(-n+2){border-bottom:0}
    #serviceDirectory .providers{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    #serviceDirectory .provider-img{height:125px}
    #serviceDirectory .provider-body{padding:11px}
    #serviceDirectory .provider h3{font-size:13px}
    #serviceDirectory .provider-meta{font-size:10px;gap:6px}
    #serviceDirectory .provider-foot .price b{font-size:14px}
    #serviceDirectory .book{padding:8px}
    #serviceDirectory .trust{align-items:flex-start;flex-direction:column;padding:22px}
    #serviceDirectory .results-top{align-items:flex-start;flex-direction:column}
}
{{-- One card a line on a phone: with its services' buttons, half a phone makes it very tall. --}}
@media(max-width:560px){#serviceDirectory .providers{grid-template-columns:1fr}}
@media(max-width:420px){
    #serviceDirectory .category-row{grid-template-columns:repeat(3,1fr)}
    #serviceDirectory .provider-img{height:110px}
    #serviceDirectory .provider-foot{align-items:flex-start;gap:5px;flex-direction:column}
    #serviceDirectory .hero h1{font-size:32px}
}
