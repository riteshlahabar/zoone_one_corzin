#tableBooking{padding-bottom:60px}
#tableBooking h1{font-family:var(--font-display);font-size:28px;letter-spacing:-.8px;color:var(--navy);margin:0 0 6px;overflow-wrap:anywhere}
#tableBooking .lead{margin:0 0 20px;color:var(--muted);font-size:14px}
#tableBooking .columns{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:20px;align-items:start}
#tableBooking .panel{margin:0}
#tableBooking .panel+.panel{margin-top:16px}
#tableBooking .panel h2{font-size:17px;color:var(--navy);margin:0 0 16px}
#tableBooking .pair{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}
#tableBooking .fieldname{display:block;font-size:13px;font-weight:700;margin-bottom:7px}
#tableBooking .times{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:8px}
#tableBooking .times.busy{opacity:.5}
#tableBooking .hint{margin:8px 0 0;font-size:13px;color:var(--navy);font-weight:700}
#tableBooking .time{border:1px solid var(--line);border-radius:10px;background:var(--white);color:var(--ink);min-height:42px;padding:0 6px;font-size:13px;font-weight:700}
#tableBooking .time:hover{border-color:var(--purple)}
#tableBooking .time.selected{background:var(--purple);border-color:var(--purple);color:var(--white)}
#tableBooking .notice{grid-column:1/-1;margin:0;padding:12px 14px;border-radius:12px;background:var(--orange-soft);color:var(--navy);font-size:13px;line-height:1.6}
#tableBooking .notice a,#tableBooking .facts a{color:var(--purple);font-weight:800}
#tableBooking .done{margin:0 0 16px;padding:13px 15px;border-radius:12px;background:rgba(22,134,91,.09);color:var(--green);font-size:14px;font-weight:700}
#tableBooking .done.bad{background:rgba(214,75,75,.10);color:var(--red)}
#tableBooking .facts{margin:0;font-size:13px}
#tableBooking .facts div{display:flex;justify-content:space-between;gap:16px;padding:10px 0;border-bottom:1px solid var(--line)}
#tableBooking .facts div:last-child{border:0}
#tableBooking .facts dt{color:var(--muted);flex-shrink:0}
#tableBooking .facts dd{margin:0;text-align:right;color:var(--navy);font-weight:700;overflow-wrap:anywhere}
#tableBooking .tips{margin:0;padding-left:18px;font-size:13px;line-height:1.7;color:var(--muted)}
#tableBooking .actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
#tableBooking .btn.stop{background:var(--white);color:var(--red);border:1px solid #F0D3D4}
#tableBooking .full{width:100%}
#tableBooking .status{display:inline-block;margin-bottom:12px;padding:7px 12px;border-radius:20px;font-size:12px;font-weight:800}
#tableBooking .status.tone-amber{color:#a96a08;background:#fff4e2}
#tableBooking .status.tone-purple{color:var(--purple);background:#f2effa}
#tableBooking .status.tone-green{color:#16865b;background:#eaf7f0}
#tableBooking .status.tone-red{color:#c44d52;background:#fdeced}
@media(max-width:860px){#tableBooking .columns{grid-template-columns:minmax(0,1fr)}}
@media(max-width:480px){
    #tableBooking .pair{grid-template-columns:minmax(0,1fr)}
    #tableBooking h1{font-size:24px}
    #tableBooking .actions .btn{flex:1 1 100%}
}
#tableBooking .choice{display:flex;flex-wrap:wrap;gap:10px}
#tableBooking .choice label{display:flex;align-items:center;gap:8px;border:1px solid var(--line);border-radius:10px;padding:10px 14px;font-size:14px;font-weight:700;cursor:pointer}
#tableBooking .choice input{width:18px;height:18px;min-height:0;margin:0;padding:0;flex:0 0 auto;accent-color:var(--purple)}
#tableBooking .choice label:has(input:checked){border-color:var(--purple);background:#f2effa;color:var(--purple)}
#tableBooking .dishes{list-style:none;margin:0;padding:0;border:1px solid var(--line);border-radius:12px;max-height:420px;overflow:auto}
#tableBooking .dishes li{display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;gap:12px;padding:10px 12px;border-bottom:1px solid var(--line);font-size:14px}
#tableBooking .dishes li:last-child{border:0}
#tableBooking .dishes li.picked{background:#faf9ff}
#tableBooking .dishname{overflow-wrap:anywhere;color:var(--navy);font-weight:700}
#tableBooking .dishprice{color:var(--muted);white-space:nowrap}
#tableBooking .plates{display:flex;align-items:center;gap:8px}
#tableBooking .plates button{width:32px;height:32px;border-radius:8px;border:1px solid var(--line);background:var(--white);font-size:18px;font-weight:800;color:var(--purple);cursor:pointer}
#tableBooking .plates button:disabled{opacity:.4;cursor:default}
#tableBooking .plates b{min-width:22px;text-align:center}
#tableBooking .foodtotal,#tableBooking .topay{margin:10px 0 0;font-size:14px;color:var(--navy)}
#tableBooking .bill{margin:0;padding:0;list-style:none;font-size:13px}
#tableBooking .bill li{display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-bottom:1px dashed var(--line)}
#tableBooking .bill li:last-child{border:0;font-weight:800}
@media(max-width:480px){#tableBooking .dishes li{grid-template-columns:minmax(0,1fr) auto}#tableBooking .dishprice{grid-row:2;grid-column:1}#tableBooking .plates{grid-row:1/3;grid-column:2}}
#tableBooking .only{display:inline-block;margin:0;padding:10px 14px;border:1px solid var(--purple);border-radius:10px;background:#f2effa;color:var(--purple);font-size:14px;font-weight:700}
#tableBooking .onlynote{margin:6px 0 0;font-size:13px;color:var(--muted)}
