#bookingSlot .top{height:36px;background:#0c143d;color:#e7e9f3;padding:0 max(5vw,24px);display:flex;align-items:center;justify-content:space-between;font-size:11px}
#bookingSlot .top b{color:#ffb45c}
#bookingSlot .righthead{display:flex;align-items:center;gap:18px}
#bookingSlot .help{font-size:12px;color:#656b7e}
#bookingSlot .profile{height:37px;width:37px;border-radius:50%;background:#f0edf8;color:var(--purple);display:grid;place-items:center;font-weight:900;font-size:12px}
#bookingSlot{max-width:1200px;margin:28px auto 70px;padding:0 22px}
#bookingSlot .crumb{font-size:11px;color:#9296a6;margin-bottom:16px}
#bookingSlot .crumb b{color:var(--navy)}
#bookingSlot .hero{position:relative;overflow:hidden;border-radius:20px;padding:24px 30px;background:linear-gradient(105deg,rgba(15,24,69,.98),rgba(49,29,113,.89)),url('https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?w=1400') center/cover;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:20px;box-shadow:0 14px 34px #171b4120}
#bookingSlot .eyebrow{font-size:10px;letter-spacing:1.8px;font-weight:900;color:#ffb45d}
#bookingSlot .hero h1{font-size:27px;letter-spacing:-.7px;margin:8px 0 6px}
#bookingSlot .hero p{font-size:11px;color:#d8d9e8;margin:0}
#bookingSlot .service-pill{background:#ffffff16;border:1px solid #ffffff35;border-radius:12px;padding:12px 15px;min-width:205px}
#bookingSlot .service-pill small{font-size:9px;color:#d6d6e5}
#bookingSlot .service-pill strong{display:block;font-size:12px;margin-top:4px}
#bookingSlot .progress{display:flex;align-items:center;justify-content:center;margin:20px 0 22px;background:#fff;border:1px solid var(--line);border-radius:14px;padding:13px 18px}
#bookingSlot .pstep{display:flex;align-items:center;gap:8px;white-space:nowrap}
#bookingSlot .pnum{height:26px;width:26px;border-radius:50%;display:grid;place-items:center;background:#f0f0f5;color:#8d91a0;font-size:10px;font-weight:900}
#bookingSlot .pstep.active .pnum,#bookingSlot .pstep.done .pnum{background:var(--purple);color:#fff}
#bookingSlot .pstep.done .pnum{background:#e8f6ef;color:var(--green)}
#bookingSlot .pstep strong{font-size:10px;color:#9a9eac}
#bookingSlot .pstep.active strong,#bookingSlot .pstep.done strong{color:var(--navy)}
#bookingSlot .pline{height:1px;width:clamp(20px,6vw,75px);background:#e5e5ed;margin:0 13px}
#bookingSlot .layout{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(290px,.75fr);gap:20px;align-items:start}
#bookingSlot .panel{background:#fff;border:1px solid var(--line);border-radius:17px;padding:21px;box-shadow:0 7px 25px #171b4107;margin-bottom:16px}
#bookingSlot .panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:18px}
#bookingSlot .panel h2{font-size:16px;color:var(--navy);margin:0 0 5px}
#bookingSlot .sub{font-size:10px;color:var(--muted);margin:0;line-height:1.5}
#bookingSlot .step-label{font-size:9px;color:var(--purple);background:#f2effa;padding:7px 10px;border-radius:30px;font-weight:900;white-space:nowrap}
#bookingSlot .provider-strip{display:flex;align-items:center;gap:12px;background:#faf9fd;border:1px solid #e8e4f0;border-radius:13px;padding:12px;margin-bottom:19px}
#bookingSlot .avatar{height:45px;width:45px;border-radius:11px;object-fit:cover}
#bookingSlot .provider-strip strong{font-size:11px;color:var(--navy);display:block}
#bookingSlot .provider-strip small{font-size:9px;color:var(--muted);display:block;margin-top:4px}
#bookingSlot .verified{margin-left:auto;font-size:9px;color:var(--green);font-weight:900;background:#eaf7f0;padding:6px 8px;border-radius:20px}
#bookingSlot .calendar-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:13px}
#bookingSlot .calendar-head strong{font-size:13px;color:var(--navy)}
#bookingSlot .monthnav{display:flex;align-items:center;gap:8px}
#bookingSlot .monthnav button{width:28px;height:28px;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--purple);font-weight:900;cursor:pointer}
#bookingSlot .monthnav span{font-size:10px;color:#656b7e;font-weight:800;min-width:85px;text-align:center}
#bookingSlot .weekdays,#bookingSlot .days{display:grid;grid-template-columns:repeat(7,1fr);gap:7px}
#bookingSlot .weekdays span{text-align:center;font-size:9px;color:#9a9eac;font-weight:800;padding:6px 0}
#bookingSlot .day{height:53px;border:1px solid #eeeef3;border-radius:10px;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;color:#51566a;cursor:pointer;transition:.15s}
#bookingSlot .day strong{font-size:12px}
#bookingSlot .day small{font-size:7px;color:#a2a6b3}
#bookingSlot .day:hover:not(:disabled){border-color:#b6a8d8;background:#faf8ff}
#bookingSlot .day.selected{background:var(--purple);border-color:var(--purple);color:#fff;box-shadow:0 5px 13px #40218f30}
#bookingSlot .day.selected small{color:#e4ddf5}
#bookingSlot .day:disabled{opacity:.35;cursor:not-allowed;background:#f7f7f9}
#bookingSlot .calendar-foot{font-size:9px;color:#9a9eac;margin-top:12px}
#bookingSlot .slothead{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
#bookingSlot .slothead strong{font-size:12px;color:var(--navy)}
#bookingSlot .slothead span{font-size:9px;color:var(--muted)}
#bookingSlot .slots{display:grid;grid-template-columns:repeat(3,1fr);gap:9px}
#bookingSlot .slot{border:1px solid #e5e4ed;background:#fff;border-radius:10px;padding:12px 8px;text-align:center;font-size:10px;font-weight:800;color:#5d6275;cursor:pointer;transition:.15s}
#bookingSlot .slot small{display:block;font-size:8px;color:#999ead;font-weight:500;margin-top:4px}
#bookingSlot .slot:hover:not(:disabled){border-color:#b7a8da}
#bookingSlot .slot.selected{background:#f4f0fb;border:1.5px solid var(--purple);color:var(--purple)}
#bookingSlot .slot:disabled{opacity:.35;cursor:not-allowed;text-decoration:line-through}
#bookingSlot .note-field{margin-top:16px}
#bookingSlot .note-field label{display:block;font-size:10px;color:#62677a;font-weight:850;margin-bottom:7px}
#bookingSlot .note-field textarea{width:100%;min-height:64px;border:1px solid #e5e5ed;border-radius:10px;padding:11px;font:inherit;font-size:10px;resize:vertical;outline:none}
#bookingSlot .note-field textarea:focus{border-color:#a595cf;box-shadow:0 0 0 3px #40218f10}
#bookingSlot .side .panel{margin-bottom:15px}
#bookingSlot .summary-top{display:flex;gap:10px;align-items:center;margin-bottom:15px}
#bookingSlot .sumicon{width:35px;height:35px;border-radius:10px;background:#f1edfa;color:var(--purple);display:grid;place-items:center}
#bookingSlot .summary-top strong{display:block;font-size:12px;color:var(--navy)}
#bookingSlot .summary-top small{font-size:9px;color:var(--muted)}
#bookingSlot .sumrow{display:flex;justify-content:space-between;gap:10px;margin:12px 0;font-size:10px;color:#777d8f}
#bookingSlot .sumrow b{color:var(--navy);text-align:right}
#bookingSlot .line{height:1px;background:var(--line);margin:14px 0}
#bookingSlot .total{display:flex;justify-content:space-between;align-items:center;font-size:11px;font-weight:900;color:var(--navy)}
#bookingSlot .total strong{font-size:18px}
#bookingSlot .hint{margin-top:13px;background:#fff7ed;border:1px solid #f4e6d4;border-radius:10px;padding:11px;font-size:9px;color:#896844;line-height:1.5}
#bookingSlot .cta{width:100%;border:0;background:linear-gradient(110deg,var(--purple),#5b37ad);border-radius:10px;padding:13px;color:#fff;font-size:11px;font-weight:900;margin-top:15px;cursor:pointer;box-shadow:0 8px 18px #40218f24}
#bookingSlot .cta:disabled{opacity:.45;cursor:not-allowed;box-shadow:none}
#bookingSlot .selection-note{text-align:center;font-size:9px;color:#999dad;margin-top:9px}
#bookingSlot .benefits{display:grid;gap:12px}
#bookingSlot .benefit{display:flex;gap:9px;align-items:center;font-size:10px;color:#666c7e}
#bookingSlot .tick{height:22px;width:22px;border-radius:7px;background:#eaf7f0;color:var(--green);display:grid;place-items:center;font-weight:900}
#bookingSlot .toast{display:none;margin-top:11px;padding:10px;border-radius:9px;background:#eaf8f1;color:#14714c;font-size:10px;font-weight:750}
@media(max-width:850px){
    #bookingSlot .layout{grid-template-columns:1fr}
    #bookingSlot .hero{align-items:flex-start}
    #bookingSlot .progress{justify-content:flex-start;overflow-x:auto}
    #bookingSlot .pline{min-width:22px}
}
@media(max-width:560px){
    #bookingSlot .righthead .help{display:none}
    #bookingSlot{padding:0 13px;margin-top:19px}
    #bookingSlot .hero{padding:21px;border-radius:16px;display:block}
    #bookingSlot .hero h1{font-size:23px}
    #bookingSlot .service-pill{display:inline-block;margin-top:15px;min-width:0}
    #bookingSlot .progress{padding:12px}
    #bookingSlot .pstep{gap:6px}
    #bookingSlot .pstep strong{font-size:9px}
    #bookingSlot .pline{margin:0 7px;min-width:18px}
    #bookingSlot .panel{padding:16px}
    #bookingSlot .day{height:47px}
    #bookingSlot .slots{grid-template-columns:repeat(2,1fr)}
    #bookingSlot .provider-strip{align-items:flex-start}
    #bookingSlot .verified{font-size:8px}
    #bookingSlot .panel-head{gap:7px}
    #bookingSlot .step-label{font-size:8px}
}
