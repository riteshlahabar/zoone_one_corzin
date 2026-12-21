{{-- Rules of shell/coupon-box, included inside the cart and checkout <style> blocks. --}}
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
