{{--
    What a service's card has on both /services and /services/category/{category}:
    its shop's name, and its price and buttons (service.card-offer). Included
    inside the page's own <style>, which says how big .ptag is.

    The card's own link lies under it all (shell.card-link-css). .cardbtns lies
    above that link too, so a second tap on a busy Book Now does not fall through
    and open the service.
--}}
.cardshop{display:block;width:fit-content;max-width:100%;color:var(--purple);font-size:12px;font-weight:700;line-height:1.35;overflow-wrap:anywhere}
.cardshop:hover{text-decoration:underline}
.card-opens .ptag .price{font-size:inherit}
.rowbtn{display:grid;place-items:center;width:100%;min-height:40px;padding:9px 10px;border:0;border-radius:9px;background:#f1eaff;color:var(--purple);font-size:11px;font-weight:850;text-align:center;cursor:pointer;transition:.2s}
.rowbtn[disabled]{opacity:.6}
@include('customer::cart.card-button-css')
.card-opens .cardbtns{position:relative;z-index:1}
.rowbtn.cardbuy{background:var(--purple);color:var(--white)}
.rowbtn.cardbuy:hover{background:var(--purple2)}
{{-- A phone keeps the hover colour on the last tapped button. --}}
@media(hover:hover){.rowbtn:not(.cardbuy):hover{background:var(--purple);color:var(--white)}}
