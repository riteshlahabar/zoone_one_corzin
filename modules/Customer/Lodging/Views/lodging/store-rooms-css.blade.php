{{-- The room types on a lodge's /stores/{id}. Included inside the page's own <style>. --}}
#storeProfile .roomtypes{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:0;padding:0;list-style:none}
#storeProfile .roomtypes>li{min-width:0;display:flex;flex-direction:column;padding:12px;border:1px solid var(--line);border-radius:14px}
#storeProfile .roomtypes h4{margin:12px 0 4px;font-size:15px;color:var(--navy);overflow-wrap:anywhere}
#storeProfile .roomtypes p{margin:0 0 8px;font-size:13px;color:var(--muted)}
#storeProfile .roomtypes b{font-size:15px;color:var(--navy)}
#storeProfile .roomtypes small{font-size:13px;font-weight:500;color:var(--muted)}
#storeProfile .roomtypes b{margin-bottom:12px}
#storeProfile .roomtypes .ldg-roomfacts{margin-bottom:12px}
/* The purple Book Now of one row of rooms lines up. */
#storeProfile .roomtypes .cardbuy{flex:none;margin-top:auto}
#storeProfile .shelfempty+.roomtypes{margin-top:16px}
#storeProfile .sectiontitle .btn{flex:none;white-space:nowrap}
@media(max-width:760px){
    #storeProfile .roomtypes{grid-template-columns:minmax(0,1fr)}
    #storeProfile .sectiontitle:has(.btn){flex-direction:column;align-items:stretch}
}
