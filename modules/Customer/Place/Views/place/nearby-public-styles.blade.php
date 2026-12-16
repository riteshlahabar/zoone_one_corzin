{{-- Page CSS for /places place-type tabs and public-place cards, from the design. Scoped to #nearbyPlaces. --}}
@push('styles')
    <style>
        #nearbyPlaces .loc-actions{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
        #nearbyPlaces .loc-btn{border:0;border-radius:10px;padding:9px 13px;background:var(--purple);color:var(--white);font-size:12px;font-weight:800;cursor:pointer}
        #nearbyPlaces .loc-btn.ghost{background:var(--white);color:var(--purple);border:1px solid var(--line)}
        #nearbyPlaces .loc-btn[disabled]{opacity:.6;cursor:wait}

        #nearbyPlaces .types-section{margin:8px 0 22px;padding:20px 0 0}
        #nearbyPlaces .public-results{padding-top:20px}
        #nearbyPlaces .kicker{font-size:10px;letter-spacing:1.6px;color:var(--orange);font-weight:850}
        #nearbyPlaces .types-section h2{font-family:var(--font-display);font-size:clamp(24px,3vw,32px);letter-spacing:-1px;color:var(--navy);margin:7px 0 16px}
        #nearbyPlaces .types{display:grid;grid-template-columns:repeat(10,1fr);gap:11px}
        #nearbyPlaces .type-tab{border:1px solid var(--line);border-radius:16px;padding:14px 7px;text-align:center;background:var(--white);cursor:pointer;transition:.2s}
        #nearbyPlaces .type-tab:hover,#nearbyPlaces .type-tab.active{border-color:#cdbef0;background:#faf8ff;transform:translateY(-3px);box-shadow:0 10px 22px #17194b0c}
        #nearbyPlaces .type-icon{width:46px;height:46px;border-radius:14px;background:#f0eaff;color:var(--purple);display:grid;place-items:center;font-size:22px;font-weight:800;margin:0 auto 9px}
        #nearbyPlaces .type-tab:nth-child(3n+1) .type-icon{background:#fff0df;color:#e97800}
        #nearbyPlaces .type-tab:nth-child(3n) .type-icon{background:#eaf0ff;color:#29469a}
        #nearbyPlaces .type-tab b{font-size:11px;color:var(--navy);display:block}

        #nearbyPlaces .map-label{position:absolute;top:15px;left:15px;z-index:2;background:var(--white);border-radius:11px;padding:10px 13px;box-shadow:var(--shadow-sm);font-size:11px;font-weight:800;color:var(--navy)}
        #nearbyPlaces .map-label span{color:var(--green)}
        #nearbyPlaces .results-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:13px}
        #nearbyPlaces .results-head strong{display:block;font-size:15px;color:var(--navy)}
        #nearbyPlaces .results-head small{font-size:11px;color:var(--muted)}
        #nearbyPlaces .view-toggle{display:flex;border:1px solid var(--line);padding:3px;border-radius:10px;background:var(--white)}
        #nearbyPlaces .view-toggle button{border:0;background:transparent;color:#747b91;padding:7px 10px;border-radius:7px;font-size:11px;font-weight:750;cursor:pointer}
        #nearbyPlaces .view-toggle button.active{background:var(--purple);color:var(--white)}

        #nearbyPlaces .place-list{display:grid;gap:12px;margin-top:14px}
        #nearbyPlaces .public-place{display:grid;grid-template-columns:96px 1fr;gap:14px;border:1px solid var(--line);border-radius:16px;padding:10px;background:var(--white);transition:.2s}
        #nearbyPlaces .public-place:hover{transform:translateY(-3px);box-shadow:var(--shadow);border-color:#d9cef3}
        #nearbyPlaces .public-icon{display:grid;place-items:center;min-height:96px;border-radius:11px;background:#f0eaff;color:var(--purple);font-size:34px;font-weight:800}
        #nearbyPlaces .place-info{min-width:0;padding:3px 2px}
        #nearbyPlaces .place-top{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
        #nearbyPlaces .place-top h3{font-size:14px;color:var(--navy);margin:0;overflow-wrap:anywhere}
        #nearbyPlaces .open,#nearbyPlaces .closed{font-size:9px;padding:5px 7px;border-radius:20px;font-weight:850}
        #nearbyPlaces .open{color:#16865c;background:#e8f7f0}
        #nearbyPlaces .closed{color:#a33;background:#fbeaea}
        #nearbyPlaces .place-type{font-size:10px;color:var(--orange);font-weight:850;text-transform:uppercase;letter-spacing:.7px;margin:6px 0}
        #nearbyPlaces .public-place .place-meta{font-size:11px;color:#747b91;display:flex;gap:8px;flex-wrap:wrap;margin:0}
        #nearbyPlaces .public-place .place-actions{display:flex;gap:7px;margin-top:12px}
        #nearbyPlaces .public-place .place-actions a{border:1px solid #e4def2;border-radius:8px;padding:7px 10px;font-size:11px;font-weight:800;color:var(--purple);background:var(--white)}
        #nearbyPlaces .public-place .place-actions .directions{background:#f0eaff;border-color:#f0eaff}
        #nearbyPlaces .empty-actions{display:flex;gap:8px;justify-content:center;margin-top:14px;flex-wrap:wrap}
        #nearbyPlaces .empty.error b{color:#a33}
        #nearbyPlaces .google-results{margin-top:14px;padding:14px;border:1px solid var(--line);border-radius:var(--radius-md);background:#fbfbfe}
        #nearbyPlaces .google-results .count{margin:0 0 2px}
        #nearbyPlaces .map-search{display:inline-block;margin-top:12px;font-size:12px;font-weight:800;color:var(--purple)}
        #nearbyPlaces .public-place .place-actions button{border:1px solid #e4def2;border-radius:8px;padding:7px 10px;font-size:11px;font-weight:800;color:var(--purple);background:var(--white);cursor:pointer}
        #nearbyPlaces .links-head{margin:4px 0 0;font-size:13px;color:var(--muted)}
        #nearbyPlaces .links-head b{display:block;margin-bottom:4px;font-size:15px;color:var(--navy)}
        #nearbyPlaces .links-head .loc-btn{margin-top:10px}

        @media(max-width:1050px){#nearbyPlaces .types{grid-template-columns:repeat(5,1fr)}}
        @media(max-width:720px){
            #nearbyPlaces .types{grid-template-columns:repeat(3,1fr);gap:9px}
            #nearbyPlaces .results-head{align-items:flex-start;flex-direction:column}
            #nearbyPlaces .public-place{grid-template-columns:72px 1fr}
            #nearbyPlaces .public-icon{min-height:72px;font-size:26px}
            #nearbyPlaces .loc-actions{margin-left:0}
        }
    </style>
@endpush
