{{-- The engagement screens' shared CSS: toolbar, card grid, empty state,
     pager and export bar. Tokens from tokens.css only. --}}
@once
@push('styles')
    <style>
        .eg-count{font-size:11px;font-weight:800;letter-spacing:1px;color:var(--purple);background:var(--purple-soft);padding:8px 12px;border-radius:999px;white-space:nowrap}
        .eg-headside{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
        .eg-headside .btn{padding:9px 14px;font-size:13px;white-space:nowrap}
        .eg-toolbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;background:var(--white);border:1px solid var(--line);border-radius:var(--radius-md);padding:12px;margin-bottom:16px}
        .eg-toolbar input,.eg-toolbar select{border:1px solid var(--line);border-radius:var(--radius-sm);padding:10px 12px;font:inherit;font-size:13px;background:var(--surface);color:var(--ink)}
        .eg-toolbar input{flex:1;min-width:200px}
        .eg-exports{display:flex;align-items:center;gap:6px;margin-left:auto}
        .eg-exports span{font-size:10px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.6px}
        .eg-exports .btn{padding:8px 11px;font-size:11px}
        .eg-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:15px}
        .eg-card{background:var(--white);border:1px solid var(--line);border-radius:var(--radius-md);overflow:hidden;display:flex;flex-direction:column}
        .eg-photo{position:relative;aspect-ratio:4/3;background:linear-gradient(135deg,var(--orange-soft),var(--purple-soft));display:grid;place-items:center}
        .eg-photo img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
        .eg-photolink{position:absolute;inset:0;display:grid;place-items:center}
        .eg-mono{font-family:var(--font-display);font-size:34px;font-weight:800;color:var(--purple)}
        .eg-tag{position:absolute;left:10px;top:10px;font-size:10px;font-weight:800;letter-spacing:.6px;background:var(--white);color:var(--navy);padding:5px 8px;border-radius:999px}
        .eg-heart{position:absolute;right:10px;top:10px;height:34px;width:34px;border-radius:50%;border:0;background:var(--white);color:var(--red);font-size:17px;cursor:pointer}
        .eg-info{padding:13px 14px 15px;display:flex;flex-direction:column;gap:6px;flex:1}
        .eg-vendor{font-size:11px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.6px}
        .eg-info h3{font-size:15px;color:var(--navy);margin:0;line-height:1.35}
        .eg-info h3 a:hover{color:var(--purple)}
        .eg-meta{display:flex;flex-wrap:wrap;gap:10px;font-size:12px;color:var(--muted)}
        .eg-off{font-size:12px;font-weight:700;color:var(--red)}
        .eg-directions{align-self:flex-start;padding:6px 0;font-size:12px;font-weight:800;color:var(--purple)}
        .eg-directions:hover{text-decoration:underline}
        .eg-actions{display:flex;gap:8px;margin-top:auto;padding-top:8px}
        .eg-actions .btn{flex:1;justify-content:center;padding:9px 10px;font-size:12px}
        /* An item's own buttons, then Remove below them. Buy Now looks as .btn.primary. */
        @include('customer::cart.card-button-css')
        .eg-buy{flex-direction:column}
        .eg-buy>.btn{flex:none}
        .eg-buy .btn{min-height:40px;border-radius:var(--radius-sm)}
        .eg-buy .cardqty .btn{width:100%}
        .eg-buy .cardstep{border-radius:var(--radius-sm);background:var(--white);color:var(--purple);box-shadow:inset 0 0 0 1px var(--purple)}
        .eg-buy .cardbuy{flex:1 1 80px;border-color:transparent;background:linear-gradient(115deg,#171F5B,var(--purple));background-origin:border-box;color:var(--white)}
        @media (hover:hover){.eg-buy .cardbuy:hover{background:linear-gradient(115deg,var(--orange),#ED6B00);background-origin:border-box}.eg-buy .cardstep button:hover{background:var(--purple);color:var(--white)}}
        .eg-empty{background:var(--white);border:1px dashed var(--line);border-radius:var(--radius-md);padding:38px 20px;text-align:center;color:var(--muted)}
        .eg-empty h3{font-family:var(--font-display);color:var(--navy);margin:0 0 6px}
        .eg-pager{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:18px;font-size:13px;color:var(--muted)}
        .eg-pager .btn{padding:8px 13px;font-size:12px}
        @media (max-width:640px){.eg-exports{margin-left:0}.eg-grid{grid-template-columns:1fr 1fr}.eg-tag{top:auto;bottom:8px;left:8px;max-width:calc(100% - 16px);border-radius:12px}}
    </style>
@endpush
@endonce
