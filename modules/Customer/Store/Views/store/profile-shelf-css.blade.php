{{-- The product cards on /stores/{id}. Included inside the page's own <style>. --}}
#storeProfile .products{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
#storeProfile .product{position:relative;display:flex;flex-direction:column;border:1px solid var(--line);border-radius:14px;overflow:hidden;transition:.2s}
#storeProfile .product:hover{transform:translateY(-3px);box-shadow:var(--shadow)}
/* A square box with the whole photo inside it: tall and wide photos are never cropped. */
#storeProfile .productphoto{display:block;width:100%;aspect-ratio:1;object-fit:contain;background:var(--bg)}
#storeProfile .productphoto.is-placeholder{object-fit:cover}
#storeProfile .productbody{flex:1;display:flex;flex-direction:column;padding:11px}
#storeProfile .shelflabel{margin-bottom:5px;font-size:11px;color:var(--muted);overflow-wrap:anywhere}
#storeProfile .productbody h4{font-size:13px;color:var(--navy);margin:0 0 6px;overflow-wrap:anywhere}
#storeProfile .unit{display:block;margin-bottom:8px;font-size:11px;color:var(--muted)}
#storeProfile .productprice{margin-bottom:10px}
/* Pushed to the bottom, so the buttons of one row line up. */
#storeProfile .smallbtn,#storeProfile .cardbtns{width:100%;margin-top:auto}
#storeProfile .cardbtns .smallbtn{margin-top:0}
#storeProfile .smallbtn{display:grid;place-items:center;min-height:40px;padding:8px;border:0;border-radius:8px;background:var(--purple-soft);color:var(--purple);text-align:center;font-size:11px;font-weight:800}
#storeProfile .smallbtn:hover{background:var(--orange-soft);color:var(--orange-ink)}
#storeProfile .smallbtn[disabled]{opacity:.6}
@include('customer::cart.card-button-css')
#storeProfile .cardstep{border-radius:8px;background:var(--purple-soft);color:var(--purple)}
#storeProfile .cardbuy{background:var(--purple);color:var(--white)}
@media(hover:hover){#storeProfile .cardstep button:hover{background:var(--orange-soft);color:var(--orange-ink)}}
#storeProfile .cardbuy:hover{background:var(--purple2);color:var(--white)}
@media(max-width:760px){
    #storeProfile .products{grid-template-columns:repeat(2,minmax(0,1fr))}
}
