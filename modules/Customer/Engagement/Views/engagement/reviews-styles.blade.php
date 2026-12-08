{{-- Reviews & Ratings page CSS. Tokens only. --}}
@push('styles')
    <style>
        .rv-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px;margin-bottom:16px}
        .rv-stats .panel{display:flex;flex-direction:column;gap:6px}
        .rv-stats small{font-size:12px;color:var(--muted)}
        .rv-stats strong{font-family:var(--font-display);font-size:30px;color:var(--navy)}
        .rv-stars{color:var(--orange);letter-spacing:2px;font-size:15px}
        .rv-block{margin-bottom:16px}
        .rv-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:13px 0;border-top:1px solid var(--line)}
        .rv-row strong,.rv-reviewhead strong{display:block;color:var(--navy);font-size:14px}
        .rv-row small,.rv-reviewhead small,.rv-reviewfoot small{font-size:12px;color:var(--muted)}
        .rv-review{border-top:1px solid var(--line);padding:15px 0}
        .rv-reviewhead,.rv-reviewfoot{display:flex;justify-content:space-between;align-items:center;gap:10px}
        .rv-review p{font-size:14px;line-height:1.6;color:var(--ink);margin:10px 0}
        .rv-overlay{position:fixed;inset:0;background:rgba(17,27,80,.45);display:grid;place-items:center;z-index:60;padding:16px}
        .rv-modal{background:var(--white);border-radius:var(--radius-md);padding:22px;width:min(520px,100%);box-shadow:var(--shadow)}
        .rv-modal h3{font-family:var(--font-display);color:var(--navy);margin:0}
        .rv-starpick{display:flex;gap:4px}
        .rv-starpick button{border:0;background:none;font-size:28px;color:var(--line);cursor:pointer;padding:0 2px}
        .rv-starpick button.on{color:var(--orange)}
        .rv-modalfoot{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}
        @media (max-width:760px){.rv-stats{grid-template-columns:1fr}.rv-row{flex-direction:column;align-items:flex-start}}
    </style>
@endpush
