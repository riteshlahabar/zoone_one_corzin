{{-- window.zoPay(options, onPaid, onClosed): Razorpay Checkout, or the
     simulated gateway's stand-in dialog (answer 10). Included inside an
     @script block; defines the function once per page. --}}
if (! window.zoPay) {
    window.zoPay = (options, onPaid, onClosed) => {
        if (options.simulated) {
            const box = document.createElement('div');
            box.setAttribute('data-zo-sim-pay', '');
            box.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:3000;display:grid;place-items:center';
            const rupees = (options.amount / 100).toLocaleString('en-IN', { style: 'currency', currency: 'INR' });
            box.innerHTML = '<div style="background:#fff;border-radius:12px;padding:24px;max-width:360px;width:92%;font-family:inherit">'
                + '<h5 style="margin:0 0 6px">Simulated payment</h5>'
                + '<p style="margin:0 0 4px;color:#555">' + (options.description || '') + '</p>'
                + '<p style="font-size:22px;font-weight:700;margin:0 0 16px">' + rupees + '</p>'
                + '<p style="font-size:12px;color:#888;margin:0 0 16px">Test mode: no money moves.</p>'
                + '<div style="display:flex;gap:8px"><button type="button" data-zo-sim="pay" class="btn btn-primary">Pay ' + rupees + '</button>'
                + '<button type="button" data-zo-sim="fail" class="btn btn-outline-danger">Fail payment</button></div></div>';
            document.body.appendChild(box);
            box.querySelector('[data-zo-sim="pay"]').onclick = () => {
                box.remove();
                onPaid({ razorpay_order_id: options.order_id, razorpay_payment_id: options.simulated.payment_id, razorpay_signature: options.simulated.signature });
            };
            box.querySelector('[data-zo-sim="fail"]').onclick = () => { box.remove(); onClosed && onClosed(); };
            return;
        }

        const start = () => {
            const rzp = new window.Razorpay({ ...options, handler: onPaid, modal: { ondismiss: () => onClosed && onClosed() } });
            rzp.open();
        };

        if (window.Razorpay) {
            return start();
        }

        const tag = document.createElement('script');
        tag.src = 'https://checkout.razorpay.com/v1/checkout.js';
        tag.onload = start;
        document.head.appendChild(tag);
    };
}
