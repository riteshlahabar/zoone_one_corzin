{{-- Dashboard layout only. Stat cards, tones, the banner and tables are the
     panel's shared look in public/assets/css/zooneone-panel.css. --}}
<style>
    .min-w-0{min-width:0}
    .flex-none{flex:none}
    .sd-row{--bs-gutter-y:1.25rem;margin-bottom:1.25rem}
    .sd-row .card{margin-bottom:0;width:100%}
    .sd-section .card-header{display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap}
    .sd-section .table td{vertical-align:middle;white-space:nowrap}
    .sd-stock-row{display:flex;justify-content:space-between;align-items:center;gap:.75rem;padding:.65rem 0;border-bottom:1px dashed var(--panel-line)}
    .sd-stock-row:last-child{border-bottom:0}
    @media (max-width:575.98px){
        .sd-hero .btn{flex:1 1 calc(50% - .5rem)}
    }
</style>
