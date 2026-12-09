{{-- Report look, in the Cuba palette. Shared by every report page. --}}
<style>
    .zo-report-hero{border:0;color:#fff;background:linear-gradient(120deg,#7366ff 0%,#5a8dee 55%,#40b8f5 100%);box-shadow:0 14px 30px rgba(115,102,255,.25)}
    .zo-report-hero h3{color:#fff}
    .zo-report-eyebrow{color:rgba(255,255,255,.75);letter-spacing:.08em}
    .zo-report-sub{color:rgba(255,255,255,.85)}
    .zo-report-hero-icon{width:60px;height:60px;border-radius:18px;display:grid;place-items:center;font-size:24px;background:rgba(255,255,255,.18)}
    .zo-report-window{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);border-radius:12px;padding:10px 14px;font-weight:600}
    .zo-report-tabs{display:flex;flex-wrap:wrap;gap:8px}
    .zo-report-tab{color:#fff;opacity:.85;padding:6px 14px;border-radius:999px;background:rgba(255,255,255,.12);font-size:13px;font-weight:500;text-decoration:none;transition:all .15s ease}
    .zo-report-tab:hover{opacity:1;color:#fff;background:rgba(255,255,255,.22)}
    .zo-report-tab.is-active{opacity:1;color:#7366ff;background:#fff;font-weight:600}
    .zo-kpi{border:0;border-left:4px solid var(--tone);background:linear-gradient(135deg,var(--tone-soft) 0%,#fff 75%);transition:transform .15s ease,box-shadow .15s ease}
    .zo-kpi:hover{transform:translateY(-2px);box-shadow:0 10px 22px var(--tone-soft)}
    .zo-kpi-icon{width:48px;height:48px;flex:none;border-radius:14px;display:grid;place-items:center;font-size:19px;color:#fff;background:var(--tone)}
    .zo-kpi-value{color:var(--tone);font-weight:700;word-break:break-word}
    .zo-tone-primary{--tone:#7366ff;--tone-soft:rgba(115,102,255,.14)}
    .zo-tone-info{--tone:#40b8f5;--tone-soft:rgba(64,184,245,.14)}
    .zo-tone-success{--tone:#54ba4a;--tone-soft:rgba(84,186,74,.15)}
    .zo-tone-warning{--tone:#e6a417;--tone-soft:rgba(255,184,41,.18)}
    .zo-tone-danger{--tone:#fc4438;--tone-soft:rgba(252,68,56,.12)}
    .zo-tone-secondary{--tone:#f73164;--tone-soft:rgba(247,49,100,.12)}
    .zo-tone-dark{--tone:#2c323f;--tone-soft:rgba(44,50,63,.10)}
    .zo-panel-title{font-weight:600}
    .zo-bar-chart{display:flex;align-items:flex-end;gap:3px;height:220px;padding-top:10px}
    .zo-bar{flex:1;display:flex;flex-direction:column;justify-content:flex-end;min-width:4px;height:100%;position:relative}
    .zo-bar span{display:block;border-radius:4px 4px 0 0}
    .zo-bar .seg-gmv{background:linear-gradient(180deg,#7366ff,#9d94ff)}
    .zo-bar .seg-rev{background:#54ba4a;border-radius:0}
    .zo-bar:hover .seg-gmv{background:#5a4ff0}
    .zo-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px}
    .zo-rank{width:28px;height:28px;border-radius:8px;display:grid;place-items:center;font-weight:700;font-size:12px;background:rgba(115,102,255,.12);color:#7366ff}
    .zo-meter{height:6px;border-radius:6px;background:rgba(115,102,255,.12);overflow:hidden}
    .zo-meter span{display:block;height:100%;background:linear-gradient(90deg,#7366ff,#40b8f5)}
    .zo-report-card{border:1px solid rgba(115,102,255,.12);transition:transform .15s ease,box-shadow .15s ease}
    .zo-report-card:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(115,102,255,.15)}
    body.dark-only .zo-kpi{background:linear-gradient(135deg,var(--tone-soft) 0%,transparent 75%)}
</style>
