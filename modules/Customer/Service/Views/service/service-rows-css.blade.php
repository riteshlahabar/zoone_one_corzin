{{--
    The service rows of a provider card (service.service-rows). Included inside
    the page's own <style>. The heart and the share icon end the name's line,
    flat, as they sit on no photo; the buttons share that line where all fit,
    else they take the next one whole.

    The card's own link lies under a row (shell.card-link-css). The name is only as
    wide as its text, and .cardbtns lies above that link too, so a second tap on a
    busy Book Now does not fall through and open the shop.
--}}
.svcrows{margin:12px 0 0;padding:0;list-style:none}
.svcrow{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;padding:11px 0;border-top:1px solid #f0eff5}
.svcname{flex:99 1 min(130px,100% - 74px);min-width:0}
.rowicons{display:flex;margin:0 -10px}
.rowicons .row-icon{position:static;background:none;box-shadow:none}
.svcname a{display:block;width:fit-content;margin-bottom:3px;color:var(--navy);font-size:13px;font-weight:700;line-height:1.35;overflow-wrap:anywhere}
.svcname a:hover{color:var(--purple)}
main .svcname .ptag .price{color:var(--navy);font-size:13px;font-weight:800}
.svcname .ptag-off{font-size:10px}
.svcrow>:last-child{flex:1 1 190px;width:auto}
.rowbtn{display:grid;place-items:center;width:100%;min-height:40px;padding:9px 10px;border:0;border-radius:9px;background:#f1eaff;color:var(--purple);font-size:11px;font-weight:850;text-align:center;cursor:pointer;transition:.2s}
.rowbtn[disabled]{opacity:.6}
@include('customer::cart.card-button-css')
.svcrow .cardbtns{position:relative;z-index:1}
.rowbtn.cardbuy{background:var(--purple);color:var(--white)}
.rowbtn.cardbuy:hover{background:var(--purple2)}
{{-- A phone keeps the hover colour on the last tapped button. --}}
@media(hover:hover){.rowbtn:not(.cardbuy):hover{background:var(--purple);color:var(--white)}}
