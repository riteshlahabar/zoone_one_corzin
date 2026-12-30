{{-- The lower half of pump.details-styles: tabs, side cards, other pumps and small screens. Plain rules for its <style>. --}}
#petrolPump .content-grid{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:28px}
#petrolPump .tabs{display:flex;gap:25px;border-bottom:1px solid var(--line);overflow:auto}
#petrolPump .tabs button{padding:14px 2px;border:0;border-bottom:2px solid transparent;background:none;color:#69718a;font:inherit;font-size:13px;font-weight:750;white-space:nowrap;cursor:pointer}
#petrolPump .tabs button.active{color:var(--purple);border-color:var(--orange)}
#petrolPump .tab-content{padding:22px 0}
#petrolPump .tab-content h3{color:var(--navy);font-size:20px;margin:0 0 12px}
#petrolPump .tab-content p{font-size:13px;line-height:1.8;color:#68708a}
#petrolPump .tab-content .about{margin:0 0 18px;white-space:pre-line;overflow-wrap:anywhere}
#petrolPump .facility-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
#petrolPump .facility{display:flex;gap:11px;align-items:center;padding:15px 13px;border:1px solid var(--line);border-radius:15px;background:var(--white)}
#petrolPump .facility.off{background:#f6f6fa}
#petrolPump .facility.off .facility-icon{filter:grayscale(1);opacity:.6}
#petrolPump .facility.off small{color:#a33}
#petrolPump .facility-icon{display:grid;place-items:center;flex-shrink:0;width:39px;height:39px;border-radius:12px;background:#f0eaff;color:var(--purple);font-size:19px}
#petrolPump .facility b{display:block;color:var(--navy);font-size:12px}
#petrolPump .facility small{color:var(--muted);font-size:10px}
#petrolPump .info-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
#petrolPump .info-item{display:flex;gap:10px;align-items:center;padding:14px;border:1px solid var(--line);border-radius:14px}
#petrolPump .info-item.hours{justify-content:space-between}
#petrolPump .info-item.today{border-color:var(--purple)}
#petrolPump .info-item>div{min-width:0}
#petrolPump .info-icon{display:grid;place-items:center;flex-shrink:0;width:36px;height:36px;border-radius:11px;background:#f0eaff;color:var(--purple)}
#petrolPump .info-item b{display:block;color:var(--navy);font-size:12px}
#petrolPump .info-item small{color:var(--muted);font-size:10px;overflow-wrap:anywhere}
#petrolPump .side-card{padding:18px;border:1px solid var(--line);border-radius:17px;background:var(--white)}
#petrolPump .side-card+.side-card{margin-top:14px}
#petrolPump .side-card h3{color:var(--navy);font-size:15px;margin:0 0 13px}
#petrolPump .map-box{border:1px solid var(--line);border-radius:17px;overflow:hidden}
#petrolPump .map-caption{padding:12px 14px;font-size:11px;line-height:1.6;color:var(--muted);overflow-wrap:anywhere}
#petrolPump .related{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
#petrolPump .related-card{border:1px solid var(--line);border-radius:16px;overflow:hidden;background:var(--white);transition:.2s}
#petrolPump .related-card:hover{transform:translateY(-4px);box-shadow:var(--shadow)}
#petrolPump .related-card img{display:block;width:100%;height:145px;object-fit:cover}
#petrolPump .related-card div{padding:13px}
#petrolPump .related-card b{display:block;color:var(--navy);font-size:13px;overflow-wrap:anywhere}
#petrolPump .related-card small{color:var(--muted);font-size:11px}
@media(max-width:900px){
    #petrolPump .main-grid{grid-template-columns:minmax(0,1fr)}
    #petrolPump .action-card{position:static}
    #petrolPump .content-grid{grid-template-columns:minmax(0,1fr) 280px}
    #petrolPump .facility-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:700px){
    #petrolPump .hero{min-height:215px;padding:26px 22px}
    #petrolPump .hero-copy{max-width:100%}
    #petrolPump .hero-art{display:none}
    #petrolPump .hero h1{font-size:32px}
    #petrolPump .gallery,#petrolPump .content-grid,#petrolPump .rate-grid,#petrolPump .ev-chargers,#petrolPump .info-list{grid-template-columns:minmax(0,1fr)}
    #petrolPump .main-photo{height:275px}
    #petrolPump .thumbs{flex-direction:row}
    #petrolPump .thumbs button{flex:0 0 88px;height:65px}
    #petrolPump .place-title-row{align-items:flex-start;flex-wrap:wrap}
    #petrolPump .place-title-row h2{font-size:29px}
    #petrolPump .verified,#petrolPump .section-head .available{margin-left:0}
    #petrolPump .updated-badge{white-space:normal}
    #petrolPump .section-head{align-items:flex-start;flex-direction:column}
    #petrolPump .related{grid-template-columns:repeat(2,minmax(0,1fr))}
    #petrolPump .related-card:last-child:nth-child(3){display:none}
}
@media(max-width:390px){
    #petrolPump .facility-grid{grid-template-columns:minmax(0,1fr)}
    #petrolPump .cng-banner{align-items:flex-start}
    #petrolPump .cng-banner .available{padding:8px;font-size:10px}
}
