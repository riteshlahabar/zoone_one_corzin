{{-- Shared by the lodging booking form and the booking's own page. --}}
#lodge{padding-bottom:60px}
#lodge h1{margin:0 0 6px;font-family:var(--font-display);font-size:28px;letter-spacing:-.8px;color:var(--navy);overflow-wrap:anywhere}
#lodge .lead{margin:0 0 20px;color:var(--muted);font-size:14px}
#lodge .columns{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:20px;align-items:start}
#lodge .panel{margin:0}
#lodge .panel+.panel{margin-top:16px}
#lodge .panel h2{margin:0 0 16px;font-size:17px;color:var(--navy);overflow-wrap:anywhere}
#lodge .full{width:100%}
#lodge .facts{margin:0;font-size:14px}
#lodge .facts div{display:flex;justify-content:space-between;gap:16px;padding:10px 0;border-bottom:1px solid var(--line)}
#lodge .facts div:last-child{border:0}
#lodge .facts dt{color:var(--muted);flex-shrink:0}
#lodge .facts dd{margin:0;text-align:right;color:var(--navy);font-weight:700;overflow-wrap:anywhere}
#lodge .facts .when{white-space:nowrap}
#lodge .facts a{color:var(--purple);font-weight:800}
#lodge .given{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px;margin:0 0 10px;padding:0;list-style:none}
#lodge .given img{display:block;width:100%;height:96px;object-fit:cover;border-radius:12px;background:var(--bg)}
#lodge .given b{display:block;margin-top:7px;font-size:14px;color:var(--navy);overflow-wrap:anywhere}
#lodge .tips{margin:0;padding-left:18px;font-size:13.5px;line-height:1.7;color:var(--muted)}
#lodge .tips li+li{margin-top:6px}
#lodge .tips b{color:var(--navy)}
#lodge .facts+.tips{margin-top:14px}
#lodge .notice{margin:14px 0 0;padding:12px 14px;border-radius:12px;background:var(--orange-soft);color:var(--navy);font-size:13.5px;line-height:1.6}
#lodge .done{margin:0 0 16px;padding:13px 15px;border-radius:12px;background:rgba(22,134,91,.09);color:var(--green);font-size:14px;font-weight:700}
#lodge .done.bad{background:rgba(214,75,75,.10);color:var(--red)}
#lodge .bill{margin:0;padding:0;list-style:none;font-size:14px}
#lodge .bill li{display:flex;justify-content:space-between;gap:12px}
#lodge .bill li+li{margin-top:8px}
#lodge .bill span:last-child{white-space:nowrap}
#lodge .total{display:flex;justify-content:space-between;align-items:baseline;gap:12px;margin:12px 0 16px;padding-top:14px;border-top:1px solid var(--line);font-weight:800;color:var(--navy)}
#lodge .total strong{font-size:26px;letter-spacing:-.8px}
#lodge .small{margin:12px 0 0;font-size:13px;line-height:1.6;color:var(--muted)}
#lodge .small.first{margin:0}
#lodge .actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}
#lodge .btn.stop{background:var(--white);color:var(--red);border:1px solid #F0D3D4}
#lodge .status{display:inline-block;margin-bottom:12px;padding:7px 12px;border-radius:20px;font-size:13px;font-weight:800}
#lodge .status.tone-amber{color:#a96a08;background:#fff4e2}
#lodge .status.tone-purple{color:var(--purple);background:#f2effa}
#lodge .status.tone-red{color:#c44d52;background:#fdeced}
#lodge .progress{display:flex;align-items:center;justify-content:center;margin:0 0 22px;padding:13px 18px;background:var(--white);border:1px solid var(--line);border-radius:14px}
#lodge .pstep{display:flex;align-items:center;gap:8px}
#lodge .pnum{flex:none;height:28px;width:28px;border-radius:50%;display:grid;place-items:center;background:#f0f0f5;color:#6d7183;font-size:12px;font-weight:900}
#lodge .pstep.past .pnum{background:#e8f6ef;color:var(--green)}
#lodge .pstep.active .pnum{background:var(--purple);color:var(--white)}
#lodge .pstep.no .pnum{background:#fdeced;color:#c44d52}
#lodge .pstep strong{font-size:13px;color:#6d7183}
#lodge .pstep:is(.past,.active) strong{color:var(--navy)}
#lodge .pline{height:1px;width:clamp(14px,6vw,75px);background:#e5e5ed;margin:0 13px}
#lodge :is(.btn,button,a):focus-visible{outline:3px solid #9D8AD8;outline-offset:2px}
@media(max-width:860px){#lodge .columns{grid-template-columns:minmax(0,1fr)}}
@media(max-width:700px){
    #lodge h1{font-size:24px}
    #lodge .panel{padding:16px}
    #lodge .progress{align-items:flex-start;padding:12px 10px}
    #lodge .pstep{flex:0 1 84px;flex-direction:column;gap:5px;text-align:center}
    #lodge .pstep strong{font-size:12px}
    #lodge .pline{flex:1;margin:14px 6px 0}
    #lodge .actions .btn{flex:1 1 100%}
}
