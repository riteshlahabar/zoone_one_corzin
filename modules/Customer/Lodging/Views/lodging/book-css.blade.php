{{-- The lodging booking form: the stay, the available room types, review and pay. --}}
#lodge .hero{position:relative;overflow:hidden;display:grid;grid-template-columns:1.2fr .8fr;align-items:center;gap:24px;min-height:180px;margin-bottom:22px;padding:22px 42px;border-radius:28px;color:var(--white);background:radial-gradient(circle at 84% 20%,rgba(245,130,0,.22),transparent 25%),linear-gradient(115deg,#101943 0%,#292064 58%,#482593 100%);box-shadow:0 22px 55px rgba(33,25,91,.17)}
#lodge .hero:after{content:"";position:absolute;width:340px;height:340px;border:1px solid #ffffff20;border-radius:50%;right:24%;top:-180px;box-shadow:0 0 0 38px #ffffff08,0 0 0 78px #ffffff06}
#lodge .hero h1{margin:10px 0;color:var(--white);font-size:clamp(26px,3.6vw,44px);line-height:1.1;letter-spacing:-1.4px}
#lodge .hero p{margin:0;max-width:520px;color:#d8d9eb;font-size:15px;line-height:1.6;overflow-wrap:anywhere}
#lodge .eyebrow{font-size:12px;letter-spacing:1.4px;color:#ffb14d;font-weight:800}
#lodge .hero img{position:relative;z-index:1;justify-self:end;width:82%;height:140px;object-fit:cover;border-radius:23px;border:4px solid #ffffff24;box-shadow:0 15px 35px #080b2a55}
#lodge .ask{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0 14px;align-items:start}
#lodge .pair{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}
#lodge .field input{height:48px}
#lodge .field-error{font-size:13px;font-weight:700}
#lodge [data-field=payment]:not(:has(.field-error)){display:none}
#lodge .datebox{position:relative;display:block}
#lodge .datebox input::-webkit-datetime-edit{opacity:0}
{{-- Laid over the browser's own text, which is in the visitor's format; the calendar button stays free. --}}
#lodge .datebox b{position:absolute;z-index:1;left:2px;right:42px;top:3px;bottom:3px;display:flex;align-items:center;padding-left:12px;border-radius:11px;background:var(--white);color:var(--ink);font-size:14px;font-weight:400;pointer-events:none}
#lodge [data-field=roomType] .done{margin:16px 0 0}
#lodge .answer .notice{margin-top:22px}
#lodge .total+.notice{margin:0 0 16px}
#lodge .answer:not(.changed)>.again,#lodge .answer.changed>.found-rooms{display:none}
#lodge .found{margin:26px 0 14px;font-size:17px;color:var(--navy);scroll-margin-top:140px}
#lodge .found small{display:block;margin-top:3px;font-size:13px;font-weight:500;color:var(--muted)}
#lodge .pickhint{margin:0 0 12px}
#lodge .typefilter{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
#lodge .typefilter button{max-width:100%;padding:11px 17px;border:1px solid var(--line);border-radius:30px;background:var(--white);color:var(--muted);font-size:13px;font-weight:800;line-height:1.3;overflow-wrap:anywhere;transition:.2s}
#lodge .typefilter :is(button:hover,[aria-pressed=true]){background:var(--navy);border-color:var(--navy);color:var(--white)}
#lodge .rooms{display:grid;gap:14px;margin:0;padding:0;list-style:none}
#lodge .room{display:grid;grid-template-columns:minmax(0,1fr) 210px;gap:18px;align-items:center;padding:18px;border:1px solid #eae8f1;border-radius:18px;background:var(--white);transition:.2s}
#lodge .room:hover{border-color:#d5c7f2;box-shadow:0 10px 26px #17194b0c}
#lodge .room h3{margin:0 0 6px;font-family:var(--font-display);font-size:19px;letter-spacing:-.4px;color:var(--navy);overflow-wrap:anywhere}
#lodge .room p{margin:0;font-size:14px;color:var(--muted)}
#lodge .room .ldg-facilities{grid-column:1/-1}
#lodge .left{display:inline-block;margin-top:12px;padding:6px 11px;border-radius:30px;background:#e8f7f0;color:#14704f;font-size:13px;font-weight:800}
#lodge .cost{text-align:right}
#lodge .cost b{display:block;font-size:15px;color:var(--navy)}
#lodge .cost b small{font-weight:500;color:var(--muted);font-size:13px}
#lodge .cost>span{display:block;margin-top:8px;font-size:13px;color:var(--muted)}
#lodge .cost strong{display:block;margin:2px 0 0;font-size:26px;letter-spacing:-.8px;color:var(--navy)}
#lodge .phead{display:flex;justify-content:space-between;align-items:baseline;gap:12px}
#lodge .change{padding:8px 0 8px 12px;margin:-8px 0;border:0;background:none;color:var(--purple);font-weight:800;font-size:14px}
#lodge .chosen{margin:0 0 12px}
#lodge .chosen b{display:block;font-size:16px;color:var(--navy);overflow-wrap:anywhere}
#lodge .chosen small{font-size:13px;color:var(--muted)}
#lodge .pay{margin:0;padding:14px;border:1px solid var(--purple);border-radius:12px;background:#f2effa;font-size:14px;color:var(--navy)}
#lodge .pay small{display:block;color:var(--muted);font-size:13px}
@media(max-width:1100px){
    #lodge .room{grid-template-columns:minmax(0,1fr)}
    #lodge .cost{grid-column:1/-1;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 16px;align-items:center;text-align:left}
    #lodge .cost>span{margin:0;grid-column:1}
    #lodge .cost strong{margin:0;grid-column:2;grid-row:1/3}
}
@media(max-width:700px){
    #lodge .hero{grid-template-columns:1fr;padding:24px 22px;min-height:0;border-radius:21px}
    #lodge .hero img{display:none}
    #lodge .ask{grid-template-columns:repeat(2,minmax(0,1fr))}
    #lodge .field input{font-size:16px}
    #lodge .datebox b{padding-left:10px;font-size:15px}
    #lodge .room{gap:14px;padding:14px}
}
@media(max-width:480px){#lodge .pair{grid-template-columns:minmax(0,1fr)}}
