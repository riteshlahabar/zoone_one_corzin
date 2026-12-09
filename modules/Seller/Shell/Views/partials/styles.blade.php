{{-- Tones are the Cuba palette's primary/info/warning/success/danger/secondary
     (the values its font-* classes resolve to), matching the admin dashboard. --}}
<style>
    .sd-tile{border:0;border-left:4px solid var(--tone);background:linear-gradient(135deg,var(--tone-soft) 0%,#fff 70%);transition:transform .15s ease,box-shadow .15s ease}
    a:hover>.sd-tile{transform:translateY(-3px);box-shadow:0 10px 24px var(--tone-soft)}
    .sd-primary{--tone:#7366ff;--tone-soft:rgba(115,102,255,.14)}
    .sd-info{--tone:#40b8f5;--tone-soft:rgba(64,184,245,.14)}
    .sd-warning{--tone:#ffb829;--tone-soft:rgba(255,184,41,.16)}
    .sd-success{--tone:#65c15c;--tone-soft:rgba(101,193,92,.15)}
    .sd-danger{--tone:#fc4438;--tone-soft:rgba(252,68,56,.13)}
    .sd-secondary{--tone:#838383;--tone-soft:rgba(131,131,131,.13)}
    .sd-icon{width:52px;height:52px;flex:none;border-radius:14px;display:grid;place-items:center;font-size:20px;color:#fff;background:var(--tone);box-shadow:0 6px 14px var(--tone-soft)}
    .sd-label{font-size:13px;letter-spacing:.2px}
    .min-w-0{min-width:0}
    .flex-none{flex:none}
    .sd-row .card{margin-bottom:0}
    .sd-fill>.card{height:100%}
    .sd-hero{border:0;background:linear-gradient(120deg,#7366ff 0%,#40b8f5 100%);color:#fff}
    .sd-hero .sd-muted{color:rgba(255,255,255,.82)}
    .sd-hero .btn-light{color:#7366ff;font-weight:600}
    .sd-hero .btn-outline-light:hover{color:#7366ff}
    .sd-section .card-header{display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap}
    .sd-section .table thead th{background:rgba(115,102,255,.08);font-weight:600;white-space:nowrap}
    .sd-section .table td{vertical-align:middle;white-space:nowrap}
    .sd-stock-row{display:flex;justify-content:space-between;align-items:center;gap:.75rem;padding:.65rem 0;border-bottom:1px dashed rgba(0,0,0,.08)}
    .sd-stock-row:last-child{border-bottom:0}
    .sd-row{--bs-gutter-y:1.25rem;margin-bottom:1.25rem}
    body.dark-only .sd-tile{background:linear-gradient(135deg,var(--tone-soft) 0%,transparent 70%)}
    body.dark-only .sd-stock-row{border-color:rgba(255,255,255,.08)}
    @media (max-width:575.98px){
        .sd-hero .btn{flex:1 1 calc(50% - .5rem)}
        .sd-tile h3{font-size:1.4rem}
    }
</style>
