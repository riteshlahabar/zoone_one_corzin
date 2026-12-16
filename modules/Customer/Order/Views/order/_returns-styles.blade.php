{{--
    Page CSS for customer::order.returns, lifted from zoone_one_returns_refunds.html
    (its <main> rules only — the header, footer and demo nav are the shell's)
    and scoped under #order-returns so chrome.css primitives stay untouched.
    Included inside the view's own @push('styles').
--}}
<style>
    #order-returns{background:#f7f8fc;padding:0 0 70px}
    #order-returns main{max-width:1180px;margin:0 auto;padding:34px 22px 0}
    #order-returns .crumb{font-size:13px;color:var(--muted);margin-bottom:18px}
    #order-returns .crumb b{color:var(--navy)}
    #order-returns .heading{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-bottom:25px}
    #order-returns .eyebrow{color:var(--orange);font-size:11px;font-weight:900;letter-spacing:1.5px;text-transform:uppercase}
    #order-returns .heading h1{margin:7px 0 8px;font-size:34px;letter-spacing:-1.2px;color:var(--navy)}
    #order-returns .heading p{margin:0;color:var(--muted);font-size:14px}
    #order-returns .help{border:1px solid #ded9f0;background:#fff;color:var(--purple);padding:11px 16px;border-radius:11px;font-weight:750;font-size:13px}
    #order-returns .layout{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(280px,.8fr);gap:22px;align-items:start}
    #order-returns .panel{background:#fff;border:1px solid var(--line);border-radius:18px;padding:22px;box-shadow:0 8px 28px rgba(23,27,65,.035)}
    #order-returns .panel h2{font-size:18px;color:var(--navy);margin:0 0 5px}
    #order-returns .sub{font-size:13px;color:var(--muted);margin:0 0 20px}
    #order-returns .orderhead{display:flex;justify-content:space-between;gap:15px;align-items:center;border-bottom:1px solid var(--line);padding-bottom:16px;margin-bottom:17px}
    #order-returns .orderid{font-weight:850;color:var(--navy);font-size:14px}
    #order-returns .date{font-size:12px;color:var(--muted);margin-top:4px}
    #order-returns .status{background:#fff5e9;color:#b96600;border-radius:30px;padding:7px 11px;font-size:11px;font-weight:800;white-space:nowrap}
    #order-returns .vendor{font-size:12px;font-weight:800;color:#767b8d;margin:15px 0 10px;text-transform:uppercase}
    #order-returns .item{display:grid;grid-template-columns:72px 1fr auto;gap:13px;align-items:center;padding:12px 0;border-bottom:1px solid #f0f0f5}
    #order-returns .item:last-of-type{border-bottom:0}
    #order-returns .thumb{width:100%;height:72px;border-radius:12px;background:#f2f2f7;display:grid;place-items:center;font-weight:900;font-size:22px;color:var(--purple)}
    #order-returns .itemname{font-size:14px;font-weight:800;color:var(--navy)}
    #order-returns .meta{font-size:12px;color:var(--muted);margin-top:5px}
    #order-returns .price{font-size:13px;font-weight:800;white-space:nowrap}
    #order-returns .selectline{display:flex;gap:10px;align-items:center;margin-top:12px;font-size:13px;color:#4e5367;flex-wrap:wrap}
    #order-returns .selectline input[type=checkbox]{accent-color:var(--purple);width:16px;height:16px}
    #order-returns .qty{width:70px;border:1px solid #e3e4ec;border-radius:8px;padding:6px 8px;font-size:13px}
    #order-returns .formgrid{display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-top:17px}
    #order-returns .field{display:flex;flex-direction:column;gap:7px;margin:0}
    #order-returns .field.full{grid-column:1/-1}
    #order-returns .field label{font-size:12px;font-weight:800;color:#555b70;margin:0}
    #order-returns .field select,#order-returns .field textarea,#order-returns .field input{border:1px solid #e3e4ec;border-radius:10px;padding:12px 13px;font-size:13px;color:var(--ink);background:#fff;outline:none;height:auto}
    #order-returns .field textarea{resize:vertical;min-height:92px}
    #order-returns .is-invalid select,#order-returns .is-invalid textarea,#order-returns .is-invalid .qty{border-color:var(--red)}
    #order-returns .hint{font-size:11px;color:var(--muted);line-height:1.5}
    #order-returns .upload{border:1.5px dashed #cfc9e2;background:#faf9fd;border-radius:12px;padding:17px;text-align:center;color:var(--purple);font-size:12px;font-weight:750;cursor:pointer}
    #order-returns .upload input{display:none}
    #order-returns .upload span{display:block;color:var(--muted);font-weight:500;margin-top:5px}
    #order-returns .primary{border:0;background:linear-gradient(110deg,var(--purple),#5b36b2);color:#fff;border-radius:11px;padding:14px 19px;font-size:13px;font-weight:850;cursor:pointer;box-shadow:0 8px 18px #40218f25}
    #order-returns .primary:hover{filter:brightness(1.08);transform:translateY(-1px)}
    #order-returns .secondary{border:1px solid #ddd8eb;background:#fff;color:var(--purple);border-radius:10px;padding:11px 15px;font-size:12px;font-weight:800;cursor:pointer;display:inline-block}
    #order-returns .actions{display:flex;justify-content:flex-end;gap:10px;margin-top:20px;align-items:center}
    #order-returns .sidecard{margin-bottom:18px}
    #order-returns .steps{display:grid;gap:17px;margin-top:19px}
    #order-returns .step{display:grid;grid-template-columns:30px 1fr;gap:11px;align-items:start}
    #order-returns .num{width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:#f0edfa;color:var(--purple);font-weight:900;font-size:12px}
    #order-returns .step strong{display:block;font-size:13px;color:var(--navy);margin:2px 0 4px}
    #order-returns .step p{margin:0;font-size:12px;line-height:1.55;color:var(--muted)}
    #order-returns .sumrow{display:flex;justify-content:space-between;font-size:13px;margin:13px 0;color:#62677a}
    #order-returns .sumrow b{color:var(--ink)}
    #order-returns .sumtotal{border-top:1px solid var(--line);padding-top:14px;display:flex;justify-content:space-between;font-size:14px;font-weight:900;color:var(--navy)}
    #order-returns .policy{background:#fff8ef;border:1px solid #f7e6cf;border-radius:14px;padding:15px;margin-top:17px}
    #order-returns .policy strong{font-size:12px;color:#9a5700}
    #order-returns .policy p{font-size:12px;line-height:1.55;color:#80664a;margin:6px 0 0;white-space:pre-line}
    #order-returns .support{font-size:13px;color:var(--muted);line-height:1.6}
    #order-returns .support a{color:var(--purple);font-weight:800}
    #order-returns .toast{margin-bottom:15px;border-radius:10px;padding:12px;font-size:13px;font-weight:700;background:#eaf8f1;color:#14714c;border:1px solid #c9ebda}
    #order-returns .toast.bad{background:#fdeeee;color:var(--red);border-color:#f3cccc}
    #order-returns .field-error{font-size:12px;color:var(--red)}
    @media(max-width:800px){#order-returns .layout{grid-template-columns:1fr}#order-returns .heading{align-items:flex-start;flex-direction:column}#order-returns .heading h1{font-size:29px}#order-returns .formgrid{grid-template-columns:1fr}#order-returns .field.full{grid-column:auto}}
    @media(max-width:480px){#order-returns main{padding:23px 14px 0}#order-returns .panel{padding:17px}#order-returns .item{grid-template-columns:60px 1fr auto;gap:10px}#order-returns .thumb{height:60px}#order-returns .price{font-size:12px}#order-returns .orderhead{align-items:flex-start}#order-returns .status{font-size:10px}}
</style>
