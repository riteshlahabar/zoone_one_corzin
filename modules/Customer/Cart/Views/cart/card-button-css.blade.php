{{--
    Add or − N +, and Buy Now, of a product card (customer::cart.card-button),
    and Add and Book Now of a service (customer::service.card-buttons).
    Included inside the page's own <style>; the page gives .cardstep and
    .cardbuy their colours and corners. The stepper is as high as the Add button
    it replaces, so a card never jumps: an edge must be an inset shadow, not a
    border. Hover colours go in a hover:hover query, or the last tapped button
    stays coloured on a phone.

    .cardqty asks for the same room whichever of the two it holds, so Buy Now
    sits beside both, or below both where the card is too narrow.
--}}
.cardbtns{display:flex;flex-wrap:wrap;gap:7px;width:100%}
.cardqty{flex:1 1 80px;min-width:0}
.cardbuy{flex:1 1 80px;white-space:nowrap;touch-action:manipulation}
.cardbuy.is-busy{opacity:.6;pointer-events:none}
.cardstep{display:flex;align-items:stretch;height:40px;overflow:hidden}
.cardstep button{flex:1 1 44px;min-width:30px;padding:0;border:0;background:none;color:inherit;font-size:19px;font-weight:700;line-height:1;touch-action:manipulation;user-select:none;transition:.2s}
.cardstep button:focus-visible{outline-offset:-3px}
.cardstep button[data-loading]{opacity:.5}
.cardcount{flex:1 0 18px;display:grid;place-items:center;font-size:14px;font-weight:800}
