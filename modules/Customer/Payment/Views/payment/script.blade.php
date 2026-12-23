{{--
    Opens Razorpay over a page that uses TakesPayment and hands back its
    answer. Include it inside the component's root element.

    Every answer leaves the page, so only one payment is ever opened on it:
    the component goes inert as the window opens, and a second one is ignored.
--}}
@script
    <script>
        @include('payment.zo-pay-js')
        $wire.on('zo-pay-open', ({ options, back }) => {
            if (window.zoPaying) {
                return;
            }

            window.zoPaying = true;
            $wire.$el.inert = true;
            $wire.$el.style.opacity = '.6';
            // Reached again with the browser's Back button: load it afresh.
            window.addEventListener('pageshow', (e) => e.persisted && window.location.reload());

            // The server did not answer: the order's own page shows what is true.
            const leave = () => window.location.assign(back);

            window.zoPay(
                options,
                (r) => $wire.confirmPayment(r.razorpay_order_id, r.razorpay_payment_id, r.razorpay_signature).catch(leave),
                () => $wire.paymentNotCompleted().catch(leave),
            );
        });
    </script>
@endscript
