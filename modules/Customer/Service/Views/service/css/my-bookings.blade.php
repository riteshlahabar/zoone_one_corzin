#myBookings .top{height:76px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 max(5%,calc((100% - 1240px)/2));position:sticky;top:0;z-index:4}
#myBookings .brand{display:flex;align-items:center;gap:10px;font-size:23px;font-weight:900;color:var(--navy)}
#myBookings .mark{width:35px;height:35px;border-radius:11px;background:linear-gradient(135deg,var(--purple),var(--navy));display:grid;place-items:center;color:#fff;position:relative}
#myBookings .mark:after{content:"";position:absolute;width:8px;height:8px;background:var(--orange);border-radius:50%;right:3px;top:3px}
#myBookings .toplinks{display:flex;gap:27px;font-size:14px;color:#59617c}
#myBookings .right{display:flex;gap:17px;align-items:center}
#myBookings .loc{font-size:13px;color:#59617c}
#myBookings .circle{width:39px;height:39px;border-radius:50%;background:#f1effb;color:var(--purple);display:grid;place-items:center;font-weight:800}
#myBookings .crumb{font-size:13px;color:#8a90a5;margin-bottom:18px}
#myBookings .crumb b{color:var(--purple)}
#myBookings .intro{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-bottom:24px}
#myBookings .intro h1{margin:0 0 8px;font-size:31px;letter-spacing:-.8px;color:var(--navy)}
#myBookings .intro p{margin:0;color:var(--muted);font-size:14px}
#myBookings .tag{background:#fff3e5;color:#a95a00;padding:9px 13px;border-radius:30px;font-size:12px;font-weight:700}
#myBookings .layout{display:grid;grid-template-columns:265px 1fr;gap:24px;align-items:start}
#myBookings .side,#myBookings .panel{background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 8px 25px #18204a08}
#myBookings .side{padding:20px 15px}
#myBookings .user{display:flex;align-items:center;gap:12px;padding:4px 7px 20px;border-bottom:1px solid var(--line);margin-bottom:17px}
#myBookings .avatar{width:43px;height:43px;border-radius:50%;background:linear-gradient(135deg,#f9d7b1,#f7a85a);display:grid;place-items:center;color:#713c10;font-weight:900}
#myBookings .user strong{display:block;font-size:14px;color:var(--navy)}
#myBookings .user small{display:block;color:#9298aa;font-size:11px;margin-top:4px}
#myBookings .navtitle{font-size:10px;font-weight:800;letter-spacing:1.1px;color:#a0a5b5;padding:12px 9px 7px}
#myBookings .ico{width:18px;text-align:center}
#myBookings .signout{border-top:1px solid var(--line);margin-top:15px;padding:16px 10px 2px;color:#d45d54;font-size:13px;font-weight:700}
#myBookings .main{display:grid;gap:18px}
#myBookings .panel{padding:22px}
#myBookings .toolbar{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:18px}
#myBookings .search{position:relative;flex:1;max-width:340px}
#myBookings .search input{width:100%;height:43px;border:1px solid #e4e6ee;border-radius:10px;padding:0 13px 0 38px;outline:none;color:#303956}
#myBookings .search:before{content:"⌕";position:absolute;left:13px;top:8px;font-size:21px;color:#9298aa}
#myBookings .search input:focus{border-color:#8b78c9;box-shadow:0 0 0 3px #40218f12}
#myBookings .filter{height:43px;border:1px solid #e4e6ee;border-radius:10px;background:#fff;padding:0 13px;color:#59617c;font-size:12px}
#myBookings .tabs{display:flex;gap:8px;overflow:auto;padding-bottom:4px;margin-bottom:17px}
#myBookings .tab{border:1px solid #e7e8ef;background:#fff;color:#737b94;border-radius:25px;padding:9px 15px;font-size:12px;font-weight:700;white-space:nowrap}
#myBookings .tab.active{background:var(--purple);border-color:var(--purple);color:#fff}
#myBookings .booking{border:1px solid #eceef4;border-radius:15px;padding:17px;margin-bottom:13px;transition:.2s}
#myBookings .booking:last-child{margin-bottom:0}
#myBookings .btop{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px}
#myBookings .id{font-size:11px;color:#8b92a7}
#myBookings .id b{color:var(--navy)}
#myBookings .status{font-size:10px;font-weight:800;border-radius:20px;padding:7px 10px}
#myBookings .upcoming{background:#fff3e5;color:#ad6100}
#myBookings .confirmed{background:#eaf7ef;color:#247343}
#myBookings .completed{background:#edf0ff;color:#4557a2}
#myBookings .cancelled{background:#fff0ef;color:#c34d47}
#myBookings .bbody{display:grid;grid-template-columns:76px 1fr auto;gap:15px;align-items:center}
#myBookings .serviceimg{width:76px;height:76px;border-radius:12px;object-fit:cover;background:#f1effb}
#myBookings .details h3{font-size:15px;color:var(--navy);margin:0 0 6px}
#myBookings .provider{font-size:11px;color:#7d849a;margin-bottom:9px}
#myBookings .meta{display:flex;flex-wrap:wrap;gap:12px;color:#717991;font-size:11px}
#myBookings .price{text-align:right;font-weight:900;color:var(--navy);font-size:15px;white-space:nowrap}
#myBookings .price small{display:block;font-weight:500;color:#9a9fb0;font-size:10px;margin-top:4px}
#myBookings .bfoot{display:flex;justify-content:space-between;align-items:center;gap:12px;border-top:1px solid #f0f1f5;margin-top:15px;padding-top:13px}
#myBookings .hint{font-size:11px;color:#8a91a5}
#myBookings .buttons{display:flex;gap:8px;flex-wrap:wrap}
#myBookings .btn{border:1px solid #e2e4ed;border-radius:8px;background:#fff;color:#5e6680;padding:8px 11px;font-size:11px;font-weight:800}
#myBookings .btn.primary{background:var(--purple);border-color:var(--purple);color:#fff}
#myBookings .btn.orange{background:#fff4e8;border-color:#ffe2bf;color:#a75c00}
#myBookings .empty{display:none;text-align:center;padding:40px 15px;color:#81889e}
#myBookings .empty strong{display:block;color:var(--navy);margin-bottom:7px}
#myBookings .toast{display:none;background:#eaf7ef;border:1px solid #ccebd6;color:#247343;padding:12px 15px;border-radius:10px;font-size:13px}
#myBookings .foot{text-align:center;color:#a0a5b5;font-size:11px;margin-top:10px}
@media(max-width:850px){
    #myBookings .layout{grid-template-columns:1fr}
    #myBookings .toplinks{display:none}
}
@media(max-width:600px){
    #myBookings .top{height:64px;padding:0 17px}
    #myBookings .loc{display:none}
    #myBookings .intro{align-items:flex-start;flex-direction:column}
    #myBookings .panel{padding:15px}
    #myBookings .toolbar{align-items:stretch;flex-direction:column}
    #myBookings .search{max-width:none}
    #myBookings .filter{width:100%}
    #myBookings .bbody{grid-template-columns:62px 1fr}
    #myBookings .serviceimg{width:62px;height:62px}
    #myBookings .price{grid-column:2;text-align:left}
    #myBookings .bfoot{align-items:flex-start;flex-direction:column}
    #myBookings .buttons{width:100%}
    #myBookings .btn{flex:1}
    #myBookings .side{padding:16px 12px}
}
