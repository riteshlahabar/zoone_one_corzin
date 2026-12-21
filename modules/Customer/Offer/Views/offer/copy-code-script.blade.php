{{-- copyOfferCode(code): the Copy button of the offer page and of the offers on a store's page. --}}
@script
    <script>
        window.copyOfferCode = function (code) {
            const done = () => window.notify ? notify('Code ' + code + ' copied.') : null;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(done).catch(() => window.notify && notify('Your code: ' + code));
            } else if (window.notify) {
                notify('Your code: ' + code);
            }
        };
    </script>
@endscript
