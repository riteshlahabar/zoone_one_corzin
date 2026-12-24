#tableBooking [data-field=table]>.field-error{margin:0 0 8px;font-size:13px;font-weight:700}
#tableBooking .slotline{margin:0 0 12px;font-size:13px;color:var(--muted)}
#tableBooking .tablegrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(178px,1fr));gap:12px}
#tableBooking .tablegrid.busy{opacity:.5}
#tableBooking .tcard{position:relative;display:flex;flex-direction:column;align-items:center;gap:3px;min-width:0;margin:0;padding:12px 8px 14px;border:1px solid var(--line);border-radius:var(--radius-sm);background:var(--white);font-size:13px;font-weight:400;line-height:1.4;text-align:center}
#tableBooking .tcard input{position:absolute;inset:0;width:100%;height:100%;min-height:0;margin:0;padding:0;border:0;opacity:0;cursor:pointer}
#tableBooking label.tcard{border-color:#A9D6C2}
#tableBooking label.tcard:hover{border-color:var(--purple)}
#tableBooking .field.is-invalid label.tcard{border-color:var(--red)}
#tableBooking label.tcard.is-picked{border-color:var(--purple);background:var(--purple-soft);box-shadow:inset 0 0 0 1px var(--purple)}
#tableBooking .tcard:has(input:focus-visible){outline:3px solid #9D8AD8;outline-offset:2px}
#tableBooking .tcard strong{max-width:100%;font-family:var(--font-display);font-size:15px;color:var(--navy);overflow-wrap:anywhere}
#tableBooking .tcard small{font-size:13px;color:var(--muted)}
#tableBooking .state{display:inline-flex;align-items:center;gap:6px;margin-top:4px;font-weight:800;color:var(--muted)}
#tableBooking .state svg{width:14px;height:14px;flex:none}
#tableBooking .state.t-free{color:var(--green)}
#tableBooking .state.t-picked{color:var(--purple)}
#tableBooking .tview-art{display:block;width:100%;height:100px}
#tableBooking .tview-art text{font-weight:600;fill:var(--muted)}
#tableBooking .tview-chair{fill:var(--white);stroke:var(--edge);stroke-width:2}
#tableBooking .tview-top{fill:var(--top);stroke:var(--edge);stroke-width:2.5}
#tableBooking .t-free{--top:#E3F4EC;--edge:var(--green)}
#tableBooking .t-free text{fill:#0F6846}
#tableBooking .t-picked{--top:var(--purple);--edge:#2E1670}
#tableBooking .t-booked{--top:var(--muted);--edge:#565B70}
#tableBooking :is(.t-picked,.t-booked) .tview-chair{fill:var(--top)}
#tableBooking :is(.t-picked,.t-booked) text{fill:var(--white)}
#tableBooking .t-closed{--top:var(--surface);--edge:#8D92A6}
#tableBooking .t-closed .tview-top{stroke-dasharray:5 4}
#tableBooking .t-small{--top:var(--white);--edge:#B9BDCC}
@media(max-width:480px){#tableBooking .tablegrid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}#tableBooking .panel{padding:16px}#tableBooking .tview-art{height:88px}}
