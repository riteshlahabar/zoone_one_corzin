{{-- For lodging.room-picks: the available rooms inside the card of their type. --}}
#lodge .picks{grid-column:1/-1;min-width:0;padding-top:14px;border-top:1px solid var(--line)}
#lodge .picks ul{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0;padding:0;list-style:none}
#lodge .picks li{min-width:0;display:flex;flex-direction:column;padding:8px;border:1px solid #eae8f1;border-radius:14px;background:var(--white)}
#lodge .picks li.on{border-color:var(--purple);background:#f7f4fd;box-shadow:0 0 0 1px var(--purple)}
#lodge .picks .ldg-strip{border-radius:10px}
#lodge .picks .ldg-strip img{height:240px}
#lodge .picks :is(.ldg-prev,.ldg-next){width:32px;height:32px;min-width:0;min-height:0;margin-top:-16px}
#lodge .picks .ldg-prev{left:5px}
#lodge .picks .ldg-next{right:5px}
#lodge .picks h4{margin:9px 2px 8px;font-size:15px;color:var(--navy);overflow-wrap:anywhere}
#lodge .picks li>.btn{width:100%;min-height:44px;margin-top:auto;padding:10px 8px}
#lodge .pickbar{position:sticky;bottom:10px;z-index:5;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px 14px;align-items:center;margin-top:12px;padding:10px 10px 10px 16px;border:1px solid var(--line);border-radius:14px;background:var(--white);box-shadow:0 8px 24px #17194b1f}
#lodge .pickbar b{font-size:15px;color:var(--navy)}
#lodge .pickbar.enough b{color:var(--green)}
#lodge .pickbar.is-invalid{border-color:var(--red)}
#lodge .pickbar .field-error{grid-column:1/-1}
@media(max-width:700px){#lodge .picks ul{grid-template-columns:minmax(0,1fr)}#lodge .picks .ldg-strip img{height:220px}}
