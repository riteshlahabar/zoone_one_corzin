@push('styles')
    <style>
        /* ====================================================================
           Shopping cart — page CSS only, in chrome.css's compact house style.

           Lifted from `zoone_one_shopping_cart_premium.html` (base pass plus
           the premium editorial pass, flattened) with every neutral swapped
           for a tokens.css variable. Nothing the shell already owns is
           restated: .wrap, .breadcrumb, .price, .old, .field, .req,
           .field-error, .is-invalid, .sr-only and the buttons all come from
           chrome.css. The .qtyfield rules below are a local shrink of the
           shell's form kit for an in-row quantity stepper, not a redefinition
           of it. The raw hexes that remain are gradient stops and alpha
           washes the design genuinely has and no token covers.
           ================================================================== */

        #cartpage{padding-bottom:40px}

        /* --- Editorial hero ---------------------------------------------- */
        .pagehead{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:15px;min-height:174px;padding:30px 38px;margin:0 0 25px;border-radius:var(--radius);background:linear-gradient(112deg,var(--navy) 0%,#28236C 58%,#49308E 100%);color:var(--white)}
        .pagehead:after{content:"";position:absolute;width:290px;height:290px;border:1px solid rgba(255,255,255,.13);border-radius:50%;right:8%;top:-145px;box-shadow:0 0 0 32px rgba(255,255,255,.03),0 0 0 66px rgba(255,255,255,.024)}
        .pagehead>div,.pagehead>a{position:relative;z-index:1}
        .pagehead h1{font-family:var(--font-display);font-size:38px;line-height:1.1;letter-spacing:-1.7px;color:var(--white);margin:10px 0 9px}
        .pagehead h1 span{color:var(--orange);font-size:15px;font-weight:650}
        .pagehead p{margin:0;font-size:12px;color:rgba(255,255,255,.82)}
        .eyebrow{display:inline-flex;color:var(--orange);font-size:9px;font-weight:900;letter-spacing:2px;text-transform:uppercase}
        .continue{background:var(--white);color:var(--purple);border:0;border-radius:30px;padding:13px 19px;font-size:11px;font-weight:800;white-space:nowrap}

        /* --- Two-column layout ------------------------------------------- */
        .layout{display:grid;grid-template-columns:minmax(0,1fr) 350px;gap:24px;align-items:start}
        .cartpanel{padding:0;background:transparent;border:0}
        .paneltop{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:2px 2px 13px}
        .paneltop h2{font-family:var(--font-display);font-size:19px;letter-spacing:-.5px;color:var(--navy);margin:0}
        .paneltop span{font-size:10px;font-weight:800;background:var(--purple-soft);color:var(--purple);padding:7px 11px;border-radius:30px;white-space:nowrap}

        /* --- One store's basket ------------------------------------------ */
        .vendor{background:var(--white);border:1px solid var(--line);border-radius:17px;padding:17px 20px 10px;margin-bottom:13px;box-shadow:var(--shadow-sm)}
        .vendorhead{display:flex;align-items:center;gap:9px;padding:0 0 14px}
        .vendorlogo{width:39px;height:39px;border-radius:12px;object-fit:cover}
        .vendorname{font-size:12px;font-weight:850;color:var(--navy)}
        .vendorname a:hover{color:var(--purple)}
        .verified{color:var(--green);background:rgba(22,134,91,.08);padding:4px 6px;border-radius:20px;font-size:8px;font-weight:850;margin-left:5px;white-space:nowrap}
        .vendorloc{font-size:9px;color:var(--muted);margin-top:3px}
        .delivery{margin-left:auto;background:rgba(22,134,91,.07);color:var(--green);border-radius:30px;font-size:9px;font-weight:750;padding:7px 11px;text-align:center}
        .vendorfoot{display:flex;justify-content:space-between;align-items:center;gap:12px;border-top:1px solid var(--line);margin-top:6px;padding:11px 0 6px;font-size:10px;color:var(--muted)}
        .vendorfoot b{color:var(--navy);font-size:12px}
        .notice{margin:0 0 10px;padding:9px 12px;border-radius:var(--radius-sm);font-size:10px;font-weight:700}
        .notice.warn{background:var(--orange-soft);color:var(--amber)}
        .notice.bad{background:rgba(214,75,75,.08);color:var(--red)}

        /* --- One line ----------------------------------------------------- */
        .item{display:grid;grid-template-columns:112px minmax(0,1fr) 78px;gap:17px;padding:16px 0;border-top:1px solid var(--line);align-items:center}
        .item:first-of-type{border-top:0}
        .item.gone .productimg,.item.gone .iteminfo h3{opacity:.55}
        .productimg{width:112px;height:105px;object-fit:cover;border-radius:12px;background:var(--bg)}
        .iteminfo h3{font-size:13px;letter-spacing:-.2px;color:var(--navy);margin:0 0 5px}
        .iteminfo h3 a:hover{color:var(--purple)}
        .iteminfo p{font-size:10px;color:var(--muted);margin:0 0 9px}
        .stock{font-size:9px;font-weight:750;color:var(--green)}
        .stock.out{color:var(--red)}
        .itemtotal{font-size:13px;font-weight:900;color:var(--navy);white-space:nowrap;text-align:right;align-self:start;padding-top:4px}

        /* --- Quantity: the shell's form kit, shrunk to fit the row -------- */
        .itemcontrols{display:flex;align-items:flex-start;gap:11px;margin-top:9px}
        .qtyfield{margin-bottom:0;max-width:160px}
        .qtyfield label{font-size:9px;font-weight:800;letter-spacing:.4px;text-transform:uppercase;color:var(--muted);margin-bottom:4px}
        .qty{display:flex;align-items:center;border:1px solid var(--line);border-radius:30px;background:var(--surface);overflow:hidden}
        .qty button{border:0;background:transparent;width:29px;height:27px;color:var(--purple);font-weight:800}
        .qty button[disabled]{opacity:.4;cursor:not-allowed}
        .qtyfield .qty input{width:42px;height:27px;border:0;border-radius:0;background:transparent;padding:0;text-align:center;font-size:11px;font-weight:800;color:var(--ink);-moz-appearance:textfield}
        .qtyfield .qty input:focus{box-shadow:none}
        .qtyfield .qty input::-webkit-outer-spin-button,.qtyfield .qty input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
        .qtyfield.is-invalid .qty{border-color:var(--red);box-shadow:0 0 0 4px rgba(214,75,75,.10)}
        .actionlink{border:0;background:none;color:var(--muted);font-size:9px;font-weight:700;padding:5px;margin-top:17px}
        .vendorfoot .actionlink{margin-top:0}
        .actionlink:hover{color:var(--red)}

        /* --- Summary aside ------------------------------------------------ */
        .summary{position:sticky;top:var(--sticky-top);background:var(--white);border:1px solid var(--line);border-radius:19px;padding:23px;box-shadow:var(--shadow-sm)}
        .summary h2{font-family:var(--font-display);font-size:18px;letter-spacing:-.5px;color:var(--navy);margin:0 0 20px}
        .line{display:flex;justify-content:space-between;gap:12px;margin:14px 0;font-size:11px;color:var(--muted)}
        .line b{color:var(--ink);font-size:11px}
        .line.discount b,.vendorfoot b.discount{color:var(--green,#16865c)}

        /* --- Coupon box (per basket) -------------------------------------- */
        .couponbox{margin:4px 0 12px;padding-top:12px;border-top:1px dashed var(--line)}
        .couponfield label{display:block;font-size:10px;font-weight:800;color:var(--navy);margin-bottom:6px}
        .coupon{display:flex;gap:7px;padding:5px;background:#f7f7fb;border-radius:12px;border:1px solid #ededf4}
        .coupon input{min-width:0;flex:1;background:transparent;border:0;padding:10px;font-size:11px;text-transform:uppercase;outline:none}
        .coupon button,.offer button{border:0;background:#eeeafa;color:#3c2686;font-size:10px;font-weight:850;border-radius:9px;padding:0 14px}
        .couponfield.is-invalid .coupon{border-color:var(--red);box-shadow:0 0 0 4px rgba(214,75,75,.10)}
        .couponmsg{display:block;font-size:10px;margin-top:6px}
        .couponmsg.bad,.couponapplied em.bad{color:var(--red)}
        .couponapplied em.good{color:var(--green,#16865c)}
        .couponapplied{display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:11px;background:#effaf5;border-radius:10px;padding:9px 12px}
        .couponapplied.bad{background:#fdf1f1}
        .couponapplied em{display:block;font-style:normal;font-size:10px;font-weight:750;margin-top:2px}
        .couponapplied .actionlink{margin-top:0}
        .offers{margin-top:10px;display:grid;gap:7px}
        .offershead{font-size:10px;font-weight:850;color:var(--navy)}
        .offer{display:flex;justify-content:space-between;align-items:center;gap:10px;border:1px dashed #d9d2f3;border-radius:10px;padding:8px 10px;font-size:11px}
        .offer small{display:block;font-size:9px;color:var(--muted);margin-top:2px}
        .offer button{padding:7px 12px}
        .divider{height:1px;background:var(--line);margin:18px 0}
        .total{display:flex;justify-content:space-between;align-items:center;color:var(--navy);font-weight:900;font-size:13px}
        .total strong{font-family:var(--font-display);font-size:25px;letter-spacing:-1px}
        .taxnote{font-size:9px;line-height:1.6;color:var(--muted);margin:8px 0 16px}
        .checkout{display:block;width:100%;border:0;border-radius:11px;background:var(--orange);color:var(--white);padding:16px;font-size:11px;font-weight:850;letter-spacing:.3px;text-align:center;box-shadow:0 8px 18px rgba(245,130,0,.20);margin-bottom:9px}
        .checkout:hover{background:var(--orange-ink);transform:translateY(-2px)}
        .checkout[disabled]{background:var(--line);color:var(--muted);box-shadow:none;cursor:not-allowed;transform:none}
        .secure{text-align:center;color:var(--muted);font-size:9px;margin:12px 0 0}

        /* --- Reassurance strip -------------------------------------------- */
        .benefits{background:var(--white);border:1px solid var(--line);border-radius:16px;padding:17px;margin-top:13px;display:grid;gap:13px}
        .benefit{display:flex;gap:10px;align-items:center}
        .benefiticon{width:34px;height:34px;display:grid;place-items:center;background:var(--purple-soft);border-radius:11px;color:var(--purple)}
        .benefit b{display:block;font-size:10px;color:var(--navy)}
        .benefit span{display:block;font-size:9px;color:var(--muted);margin-top:2px}

        /* --- Empty state --------------------------------------------------- */
        .empty{text-align:center;padding:55px 15px;background:var(--white);border:1px solid var(--line);border-radius:var(--radius-md);box-shadow:var(--shadow-sm)}
        .empty .emoji{font-size:44px}
        .empty h2{font-family:var(--font-display);color:var(--navy);margin:12px 0 5px}
        .empty p{font-size:12px;color:var(--muted)}
        .shopbtn{display:inline-block;background:var(--purple);color:var(--white);border-radius:30px;padding:12px 18px;font-size:11px;font-weight:800;margin-top:12px}

        /* --- Responsive ---------------------------------------------------- */
        @media(max-width:900px){
            .layout{grid-template-columns:minmax(0,1fr)}
            .summary{position:static;order:2}
        }
        @media(max-width:600px){
            .pagehead{min-height:155px;padding:23px 20px;border-radius:var(--radius-md);align-items:flex-start;flex-direction:column;gap:15px}
            .pagehead h1{font-size:31px}
            .pagehead p{font-size:10px}
            .continue{font-size:10px;padding:10px 14px}
            .paneltop h2{font-size:16px}
            .vendor{padding:14px 13px 8px;border-radius:14px}
            .vendorlogo{width:35px;height:35px}
            .vendorname{font-size:10px}
            .vendorloc{font-size:8px}
            .delivery{font-size:8px;padding:6px 8px}
            .item{grid-template-columns:83px minmax(0,1fr);gap:11px;padding:13px 0 17px;position:relative}
            .productimg{width:83px;height:88px;border-radius:10px}
            .iteminfo h3{font-size:11px}
            .iteminfo p{font-size:9px}
            .itemcontrols{gap:6px}
            .qty button{width:24px;height:24px}
            .actionlink{font-size:8px;padding:4px}
            .itemtotal{position:absolute;right:0;bottom:16px;font-size:11px}
            .summary{padding:18px;border-radius:16px}
            .summary h2{font-size:16px}
        }
    </style>
@endpush
