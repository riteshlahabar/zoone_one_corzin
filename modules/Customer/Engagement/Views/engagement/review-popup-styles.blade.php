{{-- Inline on purpose: the popup arrives after the page, when the head is already written. --}}
<style>
    html:has(.rp-overlay){overflow:hidden}
    .rp-overlay{position:fixed;inset:0;z-index:90;display:grid;place-items:center;padding:16px;background:rgba(17,27,80,.45)}
    .rp-box{display:flex;flex-direction:column;width:min(520px,100%);max-height:calc(100vh - 32px);max-height:calc(100dvh - 32px);background:var(--white);border-radius:var(--radius-md);box-shadow:var(--shadow);overflow:hidden}
    .rp-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:20px 22px 14px;border-bottom:1px solid var(--line)}
    .rp-head h2{margin:0;font-family:var(--font-display);font-size:20px;color:var(--navy);outline:0}
    .rp-head p{margin:4px 0 0;font-size:12px;color:var(--muted);overflow-wrap:anywhere}
    .rp-close{flex:none;width:40px;height:40px;margin:-8px -10px 0 0;border:0;border-radius:10px;background:none;font-size:26px;line-height:1;color:var(--muted)}
    .rp-body{flex:1;min-height:0;overflow-y:auto;overscroll-behavior:contain;padding:14px 22px 18px}
    .rp-note{margin:0 0 4px;font-size:12px;color:var(--muted)}
    .rp-part{min-width:0;margin:0;padding:14px 0;border:0}
    .rp-part+.rp-part{border-top:1px solid var(--line)}
    .rp-part legend{padding:0;float:left;width:100%}
    .rp-part legend+*{clear:both}
    .rp-part strong{display:block;font-size:14px;color:var(--navy);overflow-wrap:anywhere}
    .rp-kind{display:block;margin-bottom:3px;font-size:11px;font-weight:700;color:var(--muted)}
    .rp-stars{display:flex;padding-top:4px;margin-left:-6px;scroll-margin:60px}
    .rp-stars label{position:relative;display:grid;place-items:center;width:44px;height:44px;border-radius:10px;font-size:30px;line-height:1;color:#C9CCDB;cursor:pointer}
    .rp-stars label.on{color:var(--orange)}
    .rp-stars label:focus-within{box-shadow:0 0 0 3px rgba(64,33,143,.35)}
    .rp-stars.is-invalid{border-radius:10px;box-shadow:0 0 0 2px var(--red)}
    .rp-comment.field{margin:8px 0 0}
    .rp-done{display:block;margin-top:5px;font-size:12px;font-weight:700;color:var(--green)}
    .rp-foot{display:flex;justify-content:flex-end;gap:8px;padding:14px 22px;border-top:1px solid var(--line)}
    @media (max-width:560px){
        .rp-overlay{padding:0;place-items:end stretch}
        .rp-box{width:100%;max-height:92vh;max-height:92dvh;border-radius:var(--radius-md) var(--radius-md) 0 0}
        .rp-head{padding:18px 16px 12px}.rp-body{padding:12px 16px}.rp-foot{padding:12px 16px}
        .rp-foot .btn{flex:1}
        .rp-comment textarea{font-size:16px}
    }
</style>
