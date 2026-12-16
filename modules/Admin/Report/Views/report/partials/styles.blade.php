{{-- Report tabs, bars and meters. The banner, stat cards and tones are the
     panel's shared look in public/assets/css/zooneone-panel.css. --}}
<style>
    .zo-report-window{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);border-radius:12px;padding:10px 14px;font-weight:600}
    .zo-report-tabs{display:flex;flex-wrap:wrap;gap:8px}
    .zo-report-tab{color:#fff;padding:6px 14px;border-radius:999px;background:rgba(255,255,255,.12);font-size:13px;font-weight:500;text-decoration:none;transition:all .15s ease}
    .zo-report-tab:hover{opacity:1;color:#fff;background:rgba(255,255,255,.22)}
    .zo-report-tab.is-active{opacity:1;color:#5546d6;background:#fff;font-weight:600}
    .zo-panel-title{font-weight:600}
    .zo-bar-chart{display:flex;align-items:flex-end;gap:3px;height:220px;padding-top:10px}
    .zo-bar{flex:1;display:flex;flex-direction:column;justify-content:flex-end;min-width:4px;height:100%;position:relative}
    .zo-bar span{display:block;border-radius:4px 4px 0 0}
    .zo-bar .seg-gmv{background:linear-gradient(180deg,#7366ff,#9d94ff)}
    .zo-bar .seg-rev{background:#3d9a34;border-radius:0}
    .zo-bar:hover .seg-gmv{background:#5a4ff0}
    .zo-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px}
    .zo-rank{width:28px;height:28px;border-radius:8px;display:grid;place-items:center;font-weight:700;font-size:12px;background:var(--panel-head);color:var(--panel-head-text)}
    .zo-meter{height:6px;border-radius:6px;background:rgba(115,102,255,.12);overflow:hidden}
    .zo-meter span{display:block;height:100%;background:linear-gradient(90deg,#7366ff,#40b8f5)}
</style>
