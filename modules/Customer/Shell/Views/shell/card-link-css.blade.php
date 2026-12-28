{{--
    A card that opens its page wherever it is clicked. The card is .card-opens and its name's
    link .card-link, which covers the card; every other link and button lies above it.
    :where() keeps a control's own position (a heart in the corner stays there). Plain rules,
    for the page's own <style>.
--}}
.card-opens{position:relative;isolation:isolate}
.card-link:after{content:"";position:absolute;inset:0}
:where(.card-opens :is(a,button):not(.card-link)){position:relative;z-index:1}
.card-opens:has(.card-link:focus-visible){outline:3px solid var(--purple);outline-offset:2px}
.card-opens:has(.card-link:focus-visible) .card-link{outline:0}
