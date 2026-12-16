{{--
    Page CSS shared by the three per-order screens (detail, confirmation,
    tracking). Lifted from their design files with every neutral replaced by a
    token, and with the shell's primitives removed rather than restated —
    `.panel`, `.btn`, `.pill`, `.price`, `.breadcrumb`, `.kicker`, `.field`,
    `.req` and `.field-error` all come from chrome.css.

    Included inside each view's own @push('styles') block, which is why it has
    no @push of its own.
--}}
<style>
    /* --- Page heading, from the order-details / tracking designs ---------- */
    .back{font-size:11px;color:var(--purple);font-weight:800;background:var(--white);border-radius:9px;padding:9px 12px;display:inline-block;margin-bottom:18px;box-shadow:var(--shadow-sm)}
    .pagehead{display:flex;justify-content:space-between;align-items:flex-end;gap:15px;margin-bottom:22px}
    .pagehead h1{font-family:var(--font-display);font-size:35px;letter-spacing:-1.6px;color:var(--navy);margin:8px 0}
    .pagehead .sub{font-size:12px;color:var(--muted)}
    .headactions{display:flex;gap:8px;flex-wrap:wrap}

    /* --- The navy banner both designs put under the heading -------------- */
    .overview{background:linear-gradient(115deg,var(--navy),#352174);color:var(--white);border-radius:var(--radius-md);padding:21px 24px;display:flex;align-items:center;justify-content:space-between;gap:20px;box-shadow:0 15px 35px rgba(23,27,80,.19);margin-bottom:19px}
    .overview .label{font-size:9px;color:#D4D0E9;letter-spacing:1px;text-transform:uppercase}
    .overview h2{font-family:var(--font-display);font-size:18px;margin:7px 0}
    .overview p{font-size:10px;color:#D4D0E9;margin:0}

    /* --- Status chip. Tone comes from OrderStatus, never from the view. -- */
    .state{background:rgba(22,134,91,.10);color:var(--green);padding:8px 11px;border-radius:25px;font-size:10px;font-weight:800;white-space:nowrap}
    .state.transit{background:var(--orange-soft);color:var(--amber)}
    .state.cancelled{background:rgba(214,75,75,.10);color:var(--red)}

    /* --- Two-column body, and the card stack inside each column ---------- */
    .layout{display:grid;grid-template-columns:minmax(0,1fr) 315px;gap:18px;align-items:start}
    .stack{display:grid;gap:16px;align-content:start}
    .cardhead{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:15px}
    .cardhead h2{font-family:var(--font-display);font-size:15px;margin:0;color:var(--navy)}
    .hint{font-size:10px;color:var(--muted)}

    /* --- The store block and its line items ------------------------------ */
    .vendor{border:1px solid var(--line);border-radius:14px;padding:15px;margin-top:13px}
    .vendorhead{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:11px}
    .vendorname{font-size:12px;font-weight:900;color:var(--navy)}
    .vendorhead small{display:block;color:var(--muted);font-size:9px;margin-top:4px}
    .vendorfoot{display:flex;justify-content:space-between;gap:10px;border-top:1px dashed var(--line);padding-top:10px;margin-top:5px;font-size:10px;color:var(--muted)}
    .item{display:flex;align-items:center;gap:11px;padding:11px 0;border-top:1px solid var(--line)}
    .thumb{width:53px;height:53px;border-radius:10px;flex:none;display:grid;place-items:center;background:linear-gradient(135deg,var(--orange-soft),var(--purple-soft));color:var(--purple);font-family:var(--font-display);font-size:16px;font-weight:800}
    .info{flex:1;min-width:0}
    .info b{font-size:10px;color:var(--navy)}
    .info small{display:block;color:var(--muted);font-size:9px;margin-top:4px}

    /* --- Payment summary -------------------------------------------------- */
    .sumrow{display:flex;justify-content:space-between;gap:12px;font-size:10px;color:var(--muted);margin:12px 0}
    .sumrow b{color:var(--ink)}
    .sumrow.total{border-top:1px dashed var(--line);padding-top:15px;margin-top:16px}
    .sumrow.total strong{font-family:var(--font-display);font-size:23px;color:var(--navy)}
    .paynote{font-size:9px;color:var(--muted);margin-top:10px}

    /* --- Address / support rows ------------------------------------------- */
    .detailrow{display:flex;gap:11px;margin:13px 0}
    .ico{width:32px;height:32px;border-radius:10px;background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;flex:none}
    .detailrow b{font-size:10px;color:var(--navy)}
    .detailrow p{font-size:9px;color:var(--muted);line-height:1.6;margin:4px 0 0}

    /* --- The four-step progress strip ------------------------------------ */
    .timeline{display:grid;grid-template-columns:repeat(var(--steps,4),minmax(0,1fr));gap:6px;margin:20px 0 8px}
    .milestone{text-align:center;position:relative}
    .milestone:not(:last-child)::after{content:"";position:absolute;height:2px;background:var(--line);left:60%;right:-40%;top:13px}
    .milestone.done:not(:last-child)::after{background:rgba(22,134,91,.45)}
    .dot{width:27px;height:27px;border-radius:50%;display:grid;place-items:center;margin:0 auto 9px;background:var(--surface);color:var(--muted);font-size:10px;font-weight:800;position:relative;z-index:1}
    .milestone.done .dot{background:rgba(22,134,91,.10);color:var(--green)}
    .milestone.stopped .dot{background:rgba(214,69,69,.12);color:#C0392B}
    .milestone.current .dot{background:var(--purple);color:var(--white);box-shadow:0 0 0 5px var(--purple-soft)}
    .milestone b{display:block;font-size:10px;color:var(--navy)}
    .milestone small{display:block;font-size:9px;color:var(--muted);margin-top:4px}

    /* --- Notes, flashes and the page footnote ---------------------------- */
    .note{background:var(--purple-soft);border:1px solid #EEEAFB;border-radius:12px;padding:13px;font-size:10px;color:var(--muted);line-height:1.7}
    .note b{color:var(--purple)}
    .flash{border-radius:12px;padding:13px 15px;font-size:11px;font-weight:700;margin-bottom:16px}
    .flash.ok{background:rgba(22,134,91,.10);color:var(--green)}
    .flash.bad{background:rgba(214,75,75,.10);color:var(--red)}
    .pagenote{text-align:center;color:var(--muted);font-size:10px;margin-top:22px}
    .actionslist{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
    .actionslist .btn{flex:1;min-width:120px}

    @media (max-width:860px){
        .layout{grid-template-columns:minmax(0,1fr)}
        .pagehead{align-items:flex-start;flex-direction:column}
        .headactions{width:100%}
        .headactions .btn{flex:1}
        .overview{align-items:flex-start;flex-direction:column}
    }

    @media (max-width:560px){
        .pagehead h1{font-size:28px}
        .timeline{gap:2px}
        .milestone b{font-size:9px}
        .milestone small{font-size:8px}
        .dot{width:24px;height:24px}
    }
</style>
