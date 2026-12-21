{{-- Distance notes, the location prompt, and /places' cards (nearby-list-styles.blade.php) on /search. --}}
#catalog-listing .near-cell{display:flex;flex-direction:column;min-width:0}
#catalog-listing .near-cell>article{flex:1}
#catalog-listing .near-note{margin:0 0 7px;font-size:12px;font-weight:700;color:var(--green)}
#catalog-listing .near-note.away{color:var(--muted)}
#catalog-listing .near-note span{margin-left:6px}
#catalog-listing .near-ask{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:26px;padding:14px 18px;border:1px solid var(--line);border-radius:16px;background:var(--purple-soft)}
#catalog-listing .near-ask p{flex:1;min-width:200px;margin:0;color:var(--ink);font-size:14px}
#catalog-listing .near-ask .btn{padding:10px 16px;font-size:13px}
#catalog-listing .place-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
#catalog-listing .public-place{display:grid;grid-template-columns:130px 1fr;gap:14px;border:1px solid var(--line);border-radius:16px;padding:10px;background:var(--white)}
#catalog-listing .public-photo{width:100%;height:100%;min-height:96px;max-height:130px;object-fit:cover;border-radius:11px;background:var(--bg)}
#catalog-listing .place-info{min-width:0;padding:3px 2px}
#catalog-listing .place-top{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
#catalog-listing .place-top h3{font-size:14px;color:var(--navy);margin:0;overflow-wrap:anywhere}
#catalog-listing .place-top .open,#catalog-listing .place-top .closed{font-size:9px;padding:5px 7px;border-radius:20px;font-weight:850;color:#a33;background:#fbeaea}
#catalog-listing .place-top .open{color:#16865c;background:#e8f7f0}
#catalog-listing .place-type{font-size:10px;color:var(--orange);font-weight:850;text-transform:uppercase;letter-spacing:.7px;margin:6px 0}
#catalog-listing .place-meta{font-size:11px;color:var(--muted);display:flex;gap:8px;flex-wrap:wrap}
#catalog-listing .place-actions{display:flex;gap:7px;margin-top:12px}
#catalog-listing .place-actions a{border:1px solid var(--line);border-radius:8px;padding:7px 10px;font-size:11px;font-weight:800;color:var(--purple);background:var(--white)}
@media(max-width:720px){
    #catalog-listing .place-list{grid-template-columns:1fr}
    #catalog-listing .public-place{grid-template-columns:72px 1fr}
    #catalog-listing .public-photo{min-height:72px}
}
