{{--
    The − N + of a product card (customer::cart.card-button). Included inside
    the page's own <style>; the page gives .cardstep its colours and corners.
    As high as the Add button it replaces, so a card never jumps: an edge must
    be an inset shadow, not a border. Hover colours go in a hover:hover query, or
    the last tapped button stays coloured on a phone.
--}}
.cardstep{display:flex;align-items:stretch;height:40px;overflow:hidden}
.cardstep button{flex:1 1 44px;min-width:32px;padding:0;border:0;background:none;color:inherit;font-size:19px;font-weight:700;line-height:1;touch-action:manipulation;user-select:none;transition:.2s}
.cardstep button:focus-visible{outline-offset:-3px}
.cardstep button[data-loading]{opacity:.5}
.cardcount{flex:1 0 18px;display:grid;place-items:center;font-size:14px;font-weight:800}
