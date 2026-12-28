{{--
    Add and Book Now on the service cards, and the bar that books what was
    added. Included inside the page's own <style>. The two buttons sit side by
    side while both fit the card, else one above the other.
--}}
#storeProfile .svcbtns{display:flex;flex-wrap:wrap;gap:7px;margin-top:auto}
#storeProfile .svcbtns .smallbtn{flex:1 1 76px;width:auto;margin-top:0;white-space:nowrap}
#storeProfile .svcadd{background:var(--white);box-shadow:inset 0 0 0 1px var(--purple)}
#storeProfile .svcadd.is-added{background:var(--green);color:var(--white);box-shadow:none}
#storeProfile .svcbtns .is-busy{opacity:.6}
/* A phone keeps the hover colour on the last tapped button. */
@media(hover:none){#storeProfile .svcadd:not(.is-added):hover{background:var(--white);color:var(--purple)}}
/* Under the header's menus and the popups. */
#storeProfile .addedbar{position:fixed;z-index:40;left:0;right:0;bottom:0;padding:10px 0 calc(10px + env(safe-area-inset-bottom,0px));border-top:1px solid var(--line);background:var(--white);box-shadow:0 -8px 24px rgba(17,27,80,.12)}
#storeProfile .addedrow{display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:14px;line-height:1.45;color:var(--navy)}
#storeProfile .addedrow .btn{flex:none;min-height:44px;white-space:nowrap}
#storeProfile .addednote{margin:0 0 9px;padding:8px 11px;border-radius:9px;background:var(--orange-soft);color:var(--navy);font-size:12px;line-height:1.5}
/* The page ends above the bar, and the toast shows above it. */
body:has(.addedbar){--added-bar:calc(66px + env(safe-area-inset-bottom,0px));padding-bottom:var(--added-bar)}
body:has(.addednote){--added-bar:calc(112px + env(safe-area-inset-bottom,0px))}
@media(max-width:760px){body:has(.addednote){--added-bar:calc(166px + env(safe-area-inset-bottom,0px))}}
body:has(.addedbar) .toast{bottom:calc(var(--added-bar) + 14px)}
