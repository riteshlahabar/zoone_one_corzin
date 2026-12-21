{{-- CSS for catalog.reviews-panel, included whether or not its tab is open. --}}
@push('styles')
    <style>
        .rv-summary{display:flex;gap:28px;flex-wrap:wrap;padding-bottom:16px;margin-bottom:6px;border-bottom:1px solid var(--line)}
        .rv-summary>div{display:flex;flex-direction:column;gap:2px}
        .rv-big{font-family:var(--font-display);font-size:30px;line-height:1}
        .rv-stars{color:#f5a524;letter-spacing:1px}
        .rv-summary small,.rv-date{color:var(--muted);font-size:12px}
        .rv-item{padding:14px 0;border-bottom:1px solid var(--line)}
        .rv-item p{margin:6px 0 0;overflow-wrap:anywhere}
        .rv-head{display:flex;justify-content:space-between;gap:10px}
        .rv-more{margin-top:14px}
    </style>
@endpush
