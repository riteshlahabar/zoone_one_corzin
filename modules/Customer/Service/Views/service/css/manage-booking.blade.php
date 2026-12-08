#manageBooking .top{height:36px;background:#0c143d;color:#e7e9f3;padding:0 max(5vw,24px);display:flex;align-items:center;justify-content:space-between;font-size:11px}
#manageBooking .top b{color:#ffb45c}
#manageBooking .righthead{display:flex;align-items:center;gap:18px}
#manageBooking .help{font-size:12px;color:#656b7e}
#manageBooking .profile{height:37px;width:37px;border-radius:50%;background:#f0edf8;color:var(--purple);display:grid;place-items:center;font-weight:900;font-size:12px}
#manageBooking{max-width:1100px;margin:32px auto 70px;padding:0 22px}
#manageBooking .crumb{font-size:11px;color:#9296a6;margin-bottom:18px}
#manageBooking .crumb b{color:var(--navy)}
#manageBooking .hero{background:linear-gradient(112deg,#101943,#29206f 64%,#40218f);border-radius:21px;padding:27px 32px;color:#fff;box-shadow:0 18px 40px #171b4120}
#manageBooking .eyebrow{font-size:9px;letter-spacing:1.7px;font-weight:900;color:#ffb45d}
#manageBooking .hero h1{font-size:29px;letter-spacing:-.8px;margin:7px 0}
#manageBooking .hero p{font-size:11px;line-height:1.6;color:#d9d9e9;margin:0;max-width:690px}
#manageBooking .refrow{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:18px 0;flex-wrap:wrap}
#manageBooking .ref{font-size:10px;color:var(--muted)}
#manageBooking .ref b{color:var(--navy);font-size:11px}
#manageBooking .status{font-size:9px;font-weight:900;color:#a96a08;background:#fff4df;border-radius:30px;padding:8px 11px}
#manageBooking .layout{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(290px,.75fr);gap:18px;align-items:start}
#manageBooking .panel{background:#fff;border:1px solid var(--line);border-radius:17px;padding:22px;box-shadow:0 7px 25px #171b4107;margin-bottom:15px}
#manageBooking .panel h2{font-size:15px;color:var(--navy);margin:0 0 6px}
#manageBooking .sub{font-size:10px;color:var(--muted);margin:0;line-height:1.6}
#manageBooking .tabs{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:18px 0}
#manageBooking .tab{border:1px solid var(--line);border-radius:10px;background:#fff;padding:12px;color:#6f7486;font-weight:900;font-size:10px;cursor:pointer}
#manageBooking .tab.active{background:#f2effa;border-color:#d8cbed;color:var(--purple)}
#manageBooking .formrow{margin:15px 0}
#manageBooking .formrow label{display:block;font-size:9px;font-weight:900;color:var(--navy);margin-bottom:7px;letter-spacing:.35px}
#manageBooking .formrow select,#manageBooking .formrow input,#manageBooking .formrow textarea{width:100%;border:1px solid #e1e2eb;border-radius:9px;padding:11px 12px;background:#fff;color:#34394d;font:inherit;font-size:10px;outline:none}
#manageBooking .formrow textarea{min-height:86px;resize:vertical}
#manageBooking .formrow select:focus,#manageBooking .formrow input:focus,#manageBooking .formrow textarea:focus{border-color:#9a85cc;box-shadow:0 0 0 3px #40218f10}
#manageBooking .two{display:grid;grid-template-columns:1fr 1fr;gap:12px}
#manageBooking .hint{font-size:9px;color:#9296a6;margin-top:6px;line-height:1.5}
#manageBooking .btn{border-radius:9px;padding:12px 15px;font-size:10px;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;border:0}
#manageBooking .primary{background:var(--purple);color:#fff;box-shadow:0 7px 17px #40218f25}
#manageBooking .danger{background:#fff1f1;color:var(--red);border:1px solid #f0d3d4}
#manageBooking .full{width:100%;margin-top:5px}
#manageBooking .booking{display:flex;gap:12px;align-items:center;margin-top:16px}
#manageBooking .booking img{width:78px;height:70px;object-fit:cover;border-radius:11px}
#manageBooking .booking strong{font-size:11px;color:var(--navy);display:block}
#manageBooking .booking small{font-size:9px;color:var(--muted);display:block;line-height:1.6;margin-top:5px}
#manageBooking .rule{height:1px;background:var(--line);margin:17px 0}
#manageBooking .info{display:flex;gap:10px;margin:14px 0}
#manageBooking .ico{height:31px;width:31px;border-radius:9px;background:#f1edfa;color:var(--purple);display:grid;place-items:center;flex-shrink:0;font-size:14px}
#manageBooking .info strong{display:block;font-size:9px;color:var(--navy);margin:1px 0 4px}
#manageBooking .info small{font-size:9px;color:var(--muted);line-height:1.5;display:block}
#manageBooking .policy{background:#fff8eb;border:1px solid #f4e2c2;border-radius:11px;padding:13px;font-size:9px;color:#87612c;line-height:1.65;margin-top:15px}
#manageBooking .policy b{color:#8c5600}
#manageBooking .notice{background:#f7f5fc;border:1px solid #e8e1f5;border-radius:11px;padding:12px;font-size:9px;line-height:1.6;color:#62577f;margin-top:13px}
#manageBooking .notice b{color:var(--purple)}
#manageBooking .result{display:none;margin-top:13px;padding:13px;border-radius:10px;font-size:10px;line-height:1.6}
#manageBooking .result.success{display:block;background:#eaf8f1;color:#14714c}
#manageBooking .result.error{display:block;background:#fff1f1;color:#a33e45}
@media(max-width:850px){
    #manageBooking .layout{grid-template-columns:1fr}
}
@media(max-width:560px){
    #manageBooking .righthead .help{display:none}
    #manageBooking{padding:0 13px;margin-top:20px}
    #manageBooking .hero{padding:23px 20px;border-radius:17px}
    #manageBooking .hero h1{font-size:25px}
    #manageBooking .panel{padding:17px}
    #manageBooking .two{grid-template-columns:1fr;gap:0}
    #manageBooking .booking img{width:68px;height:64px}
}
