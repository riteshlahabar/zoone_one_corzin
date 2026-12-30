{{-- The top card of /stores/{id} (profile-card). Included inside the page's own <style>. --}}
#storeProfile .profile-card{position:relative;z-index:2;display:flex;flex-wrap:wrap;align-items:center;gap:16px;margin:-34px 24px 0;padding:19px 22px 0;border:1px solid var(--line);border-radius:var(--radius-md);background:var(--white);box-shadow:var(--shadow)}
#storeProfile .brandmark{flex:0 0 76px;width:76px;height:76px;border-radius:17px;object-fit:cover;border:4px solid var(--white);box-shadow:0 4px 15px #111b5018;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-family:var(--font-display);font-size:30px;font-weight:900}
/* The name keeps at least 260px: buttons that do not fit beside it take a line of their own. */
#storeProfile .identity{flex:1 1 260px;min-width:0}
#storeProfile .identity h2{display:flex;flex-wrap:wrap;align-items:center;gap:2px 10px;font-family:var(--font-display);font-size:20px;color:var(--navy);margin:0 0 5px;overflow-wrap:anywhere}
#storeProfile .verified{display:inline-flex;align-items:center;gap:5px;color:var(--green);font-size:10px;font-weight:800;white-space:nowrap}
#storeProfile .identity p{margin:0;font-size:12px;color:var(--muted)}

#storeProfile .profile-actions{display:flex;flex-wrap:wrap;gap:8px}
#storeProfile .profile-actions .savebtnwrap{display:flex}
#storeProfile .profile-actions .btn{min-height:46px;padding:12px 18px;line-height:20px;white-space:nowrap}

/* The common facilities of a lodge. Without boxes below them the card needs its own space at the foot. */
#storeProfile .highlights{order:1;flex:1 0 100%;min-width:0}
#storeProfile .highlights h3{margin:0 0 10px;font-family:var(--font-display);font-size:15px;color:var(--navy)}
#storeProfile .profile-card:not(:has(.stats)){padding-bottom:19px}

/* Edge to edge under the name. Every box draws its left and top line and the first ones are cut
   off, so the lines are right however many boxes there are and wherever they wrap. */
#storeProfile .stats{order:1;flex:1 0 100%;display:flex;flex-wrap:wrap;margin:0 -22px;border-top:1px solid var(--line);border-radius:0 0 var(--radius-md) var(--radius-md);overflow:hidden}
#storeProfile .stat{flex:1 1 0;max-width:240px;margin:-1px 0 0 -1px;padding:14px 10px 15px 22px;border:solid var(--line);border-width:1px 0 0 1px;white-space:nowrap}
#storeProfile .stat b{display:block;font-size:15px;line-height:1.4;color:var(--navy)}
#storeProfile .stat span{display:block;margin-top:2px;font-size:10px;line-height:1.4;color:var(--muted)}
@media(max-width:950px){
    #storeProfile .stat{padding-right:8px;padding-left:14px}
    #storeProfile .stat:first-child{padding-left:22px}
}
@media(max-width:760px){
    #storeProfile .profile-card{margin:-25px 9px 0;padding:14px;gap:12px 10px}
    #storeProfile .brandmark{flex-basis:58px;width:58px;height:58px;border-radius:13px;font-size:22px}
    #storeProfile .identity{flex-basis:0}
    #storeProfile .highlights{order:0}
    #storeProfile .profile-card:not(:has(.stats)){padding-bottom:14px}
    /* Three boxes in a row; the last row shares the full width. */
    #storeProfile .stats{order:0;margin:0 -14px;border-bottom:1px solid var(--line);border-radius:0}
    #storeProfile .stat,#storeProfile .stat:first-child{flex-basis:25.5%;max-width:none;padding:11px 3px 11px 13px}
    #storeProfile .stat b{font-size:14px}
    #storeProfile .profile-actions{width:100%}
    #storeProfile .profile-actions .btn,#storeProfile .profile-actions .savebtnwrap{flex:1 1 auto}
    #storeProfile .profile-actions .btn{padding:12px}
}
