{{-- The tick list of the shop's other services, in the style of the page's own cards. --}}
#bookingForm .more-hint{margin:-4px 0 12px}
#bookingForm .more-list{display:grid;gap:9px;max-height:430px;overflow-y:auto}
#bookingForm .more{border:1px solid var(--line);border-radius:13px;padding:12px 14px}
#bookingForm .more.selected{border-color:#9b8bc8;background:#f8f6fd}
#bookingForm .more.off{background:#fafafc}
#bookingForm .more-head{display:flex;gap:11px;align-items:center;cursor:pointer}
#bookingForm .more.off .more-head{cursor:not-allowed}
#bookingForm .more-head input{accent-color:var(--purple);width:16px;height:16px;flex-shrink:0;margin:0}
#bookingForm .more-name{flex:1;min-width:0;overflow-wrap:anywhere}
#bookingForm .more-name strong{display:block;font-size:12px;color:var(--navy)}
#bookingForm .more-name small{display:block;font-size:10px;line-height:1.45;color:var(--muted);margin-top:3px}
#bookingForm .more.off .more-name strong{color:#8b8fa0}
#bookingForm .more-head b{font-size:12px;color:var(--navy);white-space:nowrap}
#bookingForm .more-total{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:12px;padding:12px 14px;border-radius:11px;background:#f1edfa;font-size:11px;font-weight:800;color:var(--navy)}
#bookingForm .more-total b{font-size:15px;white-space:nowrap}
#bookingForm .question-title{font-size:11px;font-weight:850;color:var(--purple);margin:14px 0 8px}
