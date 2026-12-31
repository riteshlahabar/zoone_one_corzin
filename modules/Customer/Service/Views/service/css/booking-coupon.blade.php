{{-- Rules of booking-coupon, included inside a <style> block. The hotel booking page loads them itself: there the box comes after the page. --}}
        .bkcoupon{margin:0 0 14px;padding-bottom:14px;border-bottom:1px dashed #e9eaf2;font-size:12px}
        .bkcoupon label{display:block;font-size:11px;font-weight:800;margin-bottom:6px}
        .bkinput{display:flex;gap:7px;padding:5px;background:#f7f7fb;border:1px solid #ededf4;border-radius:12px}
        .bkinput input{flex:1;min-width:0;border:0;background:transparent;padding:9px;text-transform:uppercase;outline:none}
        .bkinput button,.bkoffer button{border:0;background:#eeeafa;color:#3c2686;font-weight:850;font-size:11px;border-radius:9px;padding:6px 12px}
        [data-field="couponCode"].is-invalid .bkinput{border-color:#d64b4b}
        .bkapplied{display:flex;justify-content:space-between;gap:10px;align-items:center;background:#effaf5;border-radius:10px;padding:9px 12px}
        .bkapplied.bad{background:#fdf1f1}
        .bkapplied em{display:block;font-style:normal;font-size:11px;font-weight:750;color:#16865c}
        .bkapplied.bad em{color:#d64b4b}
        .bklink{border:0;background:none;color:#77809a;font-size:11px;font-weight:700}
        .bkoffers{display:grid;gap:7px;margin-top:10px}
        .bkoffer{display:flex;justify-content:space-between;align-items:center;gap:10px;border:1px dashed #d9d2f3;border-radius:10px;padding:8px 10px}
        .bkoffer small{display:block;font-size:10px;color:#77809a}
