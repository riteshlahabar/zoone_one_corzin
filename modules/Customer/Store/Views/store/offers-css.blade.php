{{-- "Offers at this shop" on /stores/{id}. Included inside the page's own <style>. --}}
#storeProfile .shopoffers{padding:0;margin:0 0 22px}
#storeProfile .offershead{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:11px}
#storeProfile .offershead h3{font-family:var(--font-display);font-size:19px;color:var(--navy);margin:0}
#storeProfile .offersmore{border:0;background:none;padding:6px 0;color:var(--purple);font-size:12px;font-weight:800;white-space:nowrap}
#storeProfile .offerrow{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
#storeProfile .shopoffer{position:relative;display:grid;grid-template-columns:78px minmax(0,1fr);grid-template-rows:1fr auto;gap:11px 12px;padding:13px;border:1px solid var(--line);border-radius:var(--radius-md);background:var(--white);box-shadow:var(--shadow-sm)}
#storeProfile .shopoffer.chosen{border-color:var(--green)}
#storeProfile .shopoffer img{width:78px;height:78px;border-radius:12px;object-fit:cover;background:var(--bg)}
#storeProfile .offerbadge{display:inline-block;padding:4px 8px;border-radius:7px;background:var(--orange);color:var(--white);font-size:11px;font-weight:900}
#storeProfile .offertext h4{margin:6px 0 4px;font-size:13px;color:var(--navy);display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden;overflow-wrap:anywhere}
#storeProfile .offerlink:after{content:"";position:absolute;inset:0;border-radius:var(--radius-md)}
#storeProfile .offerlink:focus-visible{outline:0}
#storeProfile .offerlink:focus-visible:after{outline:3px solid var(--purple);outline-offset:-3px}
#storeProfile .offertext p{margin:0 0 3px;font-size:11px;line-height:1.5;color:var(--muted)}
#storeProfile .offertext b{color:var(--navy)}
#storeProfile .offerfoot{position:relative;z-index:1;grid-column:1/-1;display:flex;align-items:stretch;gap:8px}
#storeProfile .offercode{flex:1 1 auto;min-width:0;padding:9px 10px;border:1px dashed var(--purple2);border-radius:9px;background:var(--purple-soft);color:var(--purple);font-size:11px;overflow-wrap:anywhere}
#storeProfile .offerapply{flex:0 0 auto;display:flex;align-items:center;padding:10px 13px;border:0;border-radius:9px;background:var(--purple);color:var(--white);font-size:11px;font-weight:800;white-space:nowrap}
#storeProfile button.offerapply:hover{background:var(--purple2)}
#storeProfile .offerapply.done{background:rgba(22,134,91,.08);color:var(--green)}
#storeProfile .offernote{margin:0;font-size:12px;color:var(--green)}
#storeProfile .offernote span{display:block;margin-top:11px}
#storeProfile .offernote .gone{color:var(--red)}
@media(max-width:950px){
    #storeProfile .offerrow{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:760px){
    /* One row that scrolls sideways; the next card peeks in. */
    #storeProfile .offerrow{display:flex;overflow-x:auto;scroll-snap-type:x proximity;padding-bottom:6px}
    #storeProfile .shopoffer{flex:0 0 86%;scroll-snap-align:start;box-shadow:none}
    #storeProfile .shopoffer:only-child{flex-basis:100%}
}
