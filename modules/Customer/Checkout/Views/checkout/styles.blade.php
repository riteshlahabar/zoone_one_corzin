{{--
    Checkout's own CSS, from zoone_one_checkout_premium.html's <style>, with
    every neutral and brand value replaced by a tokens.css variable and every
    rule scoped under #checkout so nothing can leak into another screen.

    What is deliberately NOT here: .panel, .field, .req, .field-error,
    .is-invalid, .btn, .kicker, .textlink, .sr-only and .wrap. Those are the
    shell's primitives in chrome.css; where the design's own version differed
    cosmetically (its .card padding, its own label sizing) the shell's version
    wins. The raw rgba() values below are alpha washes of navy, purple, green,
    red and orange, and the one #FF9C2F is the design's gradient stop — no
    neutral, border, text or brand colour is written as a hex.
--}}
<style>
    /* --- Page frame -------------------------------------------------- */
    #checkout .ckwrap { margin: 34px auto 64px }
    #checkout .back { display: inline-block; font-size: 12px; font-weight: 800; color: var(--purple); background: var(--white); padding: 8px 12px; border-radius: 10px; box-shadow: var(--shadow-sm); margin-bottom: 20px }
    #checkout .heading { margin-bottom: 28px }
    #checkout .heading h1 { font-family: var(--font-display); font-size: 38px; letter-spacing: -1.6px; color: var(--navy); margin: 10px 0 7px }
    #checkout .sub { font-size: 14px; color: var(--muted); margin: 0 }
    #checkout .layout { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 24px; align-items: start }
    #checkout .ckcard { margin-bottom: 18px }
    #checkout .ckactions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 16px 0 0 }

    /* --- Card heads -------------------------------------------------- */
    #checkout .cardhead { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px }
    #checkout .cardhead h2, #checkout .summary h2 { font-family: var(--font-display); font-size: 17px; letter-spacing: -.3px; color: var(--navy); margin: 0 }
    #checkout .hint { font-size: 12px; color: var(--muted); text-align: right }

    /* --- The address selector ---------------------------------------- */
    #checkout .addrsearch { display: flex; gap: 10px; align-items: flex-start }
    #checkout .ckseek { flex: 1; min-width: 0 }
    #checkout .ckadd { height: 46px; padding: 0 16px; font-size: 13px; white-space: nowrap }
    #checkout .address, #checkout .payment { display: flex; gap: 12px; align-items: flex-start; width: 100%; text-align: left; background: var(--white); border: 1px solid var(--line); border-radius: var(--radius-sm); padding: 16px; margin: 10px 0; cursor: pointer }
    #checkout .payment { align-items: center; border-radius: 14px }
    #checkout .paychoice { margin: 12px 0 }
    #checkout .address:hover, #checkout .payment:hover { border-color: rgba(64, 33, 143, .3) }
    #checkout .address.selected, #checkout .payment.chosen { border: 1.5px solid var(--purple2); background: linear-gradient(110deg, var(--purple-soft), var(--white)); box-shadow: 0 5px 16px rgba(64, 33, 143, .06) }
    #checkout .radio { width: 17px; height: 17px; border: 2px solid rgba(17, 27, 80, .22); border-radius: 50%; margin-top: 2px; flex: none }
    #checkout .payment .radio { width: 16px; height: 16px; margin: 0 }
    #checkout .address.selected .radio, #checkout .payment.chosen .radio { border: 5px solid var(--purple) }
    #checkout .checkout-address-body { flex: 1; min-width: 0 }
    #checkout .checkout-address-body strong, #checkout .payment strong { display: block; font-size: 13px; color: var(--ink) }
    #checkout .ckaddr { display: block; font-size: 12px; color: var(--muted); line-height: 1.7; margin: 6px 0 }
    #checkout .checkout-address-body small, #checkout .payment small { display: block; font-size: 11px; color: var(--muted); margin-top: 4px }
    #checkout .tag { display: inline-block; background: var(--purple-soft); color: var(--purple); font-size: 9px; font-weight: 800; letter-spacing: .6px; padding: 4px 8px; border-radius: 20px; margin-left: 7px }
    #checkout [data-field="addressId"].is-invalid { box-shadow: 0 0 0 4px rgba(214, 75, 75, .12) }

    /* --- The inline add-address form --------------------------------- */
    #checkout .newaddress { border: 1px solid var(--line); border-radius: var(--radius-md); background: var(--surface); padding: 18px; margin: 14px 0 }
    #checkout .ckformhead { display: block; font-size: 13px; color: var(--ink); margin-bottom: 14px }
    #checkout .ckgrid { display: grid; grid-template-columns: 1fr 1fr; column-gap: 14px }
    #checkout .ckfull { grid-column: 1 / -1 }
    #checkout .ckcheck { display: flex; gap: 9px; align-items: center; font-size: 13px; color: var(--ink); margin: 0 0 16px }
    #checkout .ckcheck input { width: 16px; height: 16px }
    #checkout .formactions { display: flex; justify-content: flex-end; gap: 10px }

    /* --- Order summary ---------------------------------------------- */
    #checkout .vendor { border-top: 1px solid var(--line); padding-top: 16px; margin-top: 16px }
    #checkout .vendor:first-of-type { border: 0; margin: 0; padding: 0 }
    #checkout .vendorname { display: flex; align-items: center; gap: 9px; font-size: 13px; font-weight: 800; color: var(--ink); margin-bottom: 10px }
    #checkout .vendorname:before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: var(--orange); flex: none }
    #checkout .product { display: flex; align-items: center; gap: 14px; margin: 13px 0 }
    #checkout .thumb { width: 62px; height: 62px; flex: none; border-radius: var(--radius-sm); object-fit: cover; background: var(--surface) }
    #checkout .ckthumb { display: grid; place-items: center; font-family: var(--font-display); font-size: 22px; font-weight: 800; color: var(--purple); background: var(--purple-soft) }
    #checkout .prodinfo { flex: 1; min-width: 0 }
    #checkout .prodinfo strong { font-size: 13px; color: var(--ink) }
    #checkout .prodinfo span { display: block; font-size: 11px; color: var(--muted); margin-top: 5px }
    #checkout .ckgone { color: var(--red); font-style: normal; font-weight: 700 }
    #checkout .prodprice { font-size: 13px; font-weight: 800; color: var(--navy) }
    #checkout .deliverynote { background: rgba(22, 134, 91, .07); border: 1px solid rgba(22, 134, 91, .18); color: var(--green); border-radius: 11px; padding: 12px 14px; font-size: 12px; line-height: 1.6; margin-top: 14px }
    #checkout .blocked { background: rgba(214, 75, 75, .07); border: 1px solid rgba(214, 75, 75, .2); color: var(--red); border-radius: 11px; padding: 13px 15px; font-size: 13px; font-weight: 600; line-height: 1.6; margin: 0 0 16px }
    #checkout .blocked a { color: var(--red); text-decoration: underline }

    @include('customer::shell.coupon-css')
    /* The box at checkout's text sizes, with full-size touch targets. */
    #checkout .couponbox { margin: 16px 0 4px; padding-top: 16px }
    #checkout .couponfield { margin-bottom: 0 }
    #checkout .couponfield label, #checkout .offershead { font-size: 13px }
    #checkout .coupon input { height: 40px; font-size: 14px; box-shadow: none }
    #checkout .coupon input::placeholder { text-transform: none }
    #checkout .coupon button, #checkout .offer button { flex: none; min-height: 40px; font-size: 12px; padding: 0 16px; cursor: pointer }
    #checkout .couponapplied, #checkout .offer { font-size: 13px }
    #checkout .couponapplied > span, #checkout .offer > span { min-width: 0; overflow-wrap: anywhere }
    #checkout .couponapplied em, #checkout .couponmsg { font-size: 12px }
    #checkout .offer small { font-size: 11px }
    #checkout .couponbox .actionlink { flex: none; border: 0; background: none; color: var(--red); font-size: 12px; font-weight: 700; min-height: 40px; padding: 0 6px; cursor: pointer }
    #checkout .sumline.discount strong { color: var(--green) }

    /* --- The price aside -------------------------------------------- */
    #checkout .summary { position: sticky; top:var(--sticky-top) }
    #checkout .summary h2 { font-size: 19px; letter-spacing: -.4px; margin-bottom: 20px }
    #checkout .sumline { display: flex; justify-content: space-between; gap: 14px; font-size: 13px; color: var(--muted); margin: 15px 0 }
    #checkout .sumline strong { font-size: 13px; color: var(--ink) }
    #checkout .ckshort { color: var(--red) }
    #checkout .total { border-top: 1px dashed var(--line); padding-top: 18px; margin-top: 19px; font-size: 14px }
    #checkout .total strong { font-family: var(--font-display); font-size: 25px; letter-spacing: -.8px; color: var(--navy) }
    #checkout .place { width: 100%; border: 0; border-radius: 13px; padding: 17px; margin-top: 16px; font-size: 14px; font-weight: 800; color: var(--white); background: linear-gradient(110deg, var(--orange), #FF9C2F); box-shadow: 0 10px 22px rgba(245, 130, 0, .2); cursor: pointer }
    #checkout .place:hover { transform: translateY(-2px) }
    #checkout .place[disabled] { opacity: .5; transform: none; cursor: not-allowed }
    #checkout .secure { text-align: center; font-size: 11px; color: var(--muted); line-height: 1.8; margin-top: 12px }
    #checkout .secure span { color: var(--green) }
    #checkout .helpcard { background: var(--purple-soft) }
    #checkout .helpcard b { display: block; font-size: 13px; color: var(--ink); margin-bottom: 7px }
    #checkout .helpcard p { font-size: 12px; color: var(--muted); line-height: 1.6; margin: 0 0 10px }

    @media (max-width: 900px) {
        #checkout .layout { grid-template-columns: 1fr }
        #checkout .summary { position: static }
    }

    @media (max-width: 560px) {
        #checkout .ckwrap { margin: 22px auto 44px }
        #checkout .heading h1 { font-size: 29px }
        #checkout .cardhead { flex-direction: column; align-items: flex-start; gap: 6px }
        #checkout .hint { text-align: left }
        #checkout .addrsearch { flex-direction: column }
        #checkout .ckadd { width: 100% }
        #checkout .ckgrid { grid-template-columns: 1fr }
        #checkout .thumb { width: 52px; height: 52px }
        #checkout .total strong { font-size: 23px }
        #checkout .coupon input { font-size: 16px }
    }
</style>
