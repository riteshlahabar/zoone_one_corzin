{{-- Admin > Settings > WhatsApp. The engine address and key come from the
     server's environment and are never shown or edited here. --}}
<div class="container-fluid wa-page">
    @if ($refusedAddress)
        <div class="alert alert-light-danger" role="alert">
            WHATSAPP_BASE_URL is set but not accepted: it must start with https://, or be
            http://127.0.0.1 or http://localhost. WhatsApp stays off until it is fixed.
        </div>
    @elseif (! $configured)
        <div class="alert alert-light-warning" role="alert">
            WhatsApp is off. Set WHATSAPP_BASE_URL and WHATSAPP_API_KEY in the server's .env, then
            run <code>php artisan config:cache</code>. No message is queued or sent until then.
        </div>
    @endif

    <div class="row">
        <div class="col-xl-6">
            <livewire:admin.whatsapp-connection />
        </div>
        <div class="col-xl-6">
            <livewire:admin.whatsapp-test-message />
        </div>
    </div>

    <livewire:admin.whatsapp-messages />

    <livewire:admin.whatsapp-log />
</div>

<style>
    .wa-page .wa-qr { width: 240px; max-width: 100%; height: auto; border: 1px solid #eee; border-radius: 8px; }
    .wa-page .wa-text { white-space: pre-wrap; word-break: break-word; }
    .wa-page .wa-field { padding: 5px 9px; }
    .wa-page .wa-preview { padding: 10px 12px; min-height: 42px; background: rgba(101, 193, 92, .12); border-radius: 8px; }
    .wa-page .table td, .wa-page .table th { vertical-align: middle; }
    /* Narrow screens scroll the table sideways instead of squeezing the text. */
    .wa-page .wa-table { min-width: 620px; }
    /* The editor stays as wide as what is on screen and does not scroll away with the table. */
    .wa-page .wa-scroll { container-type: inline-size; }
    .wa-page .wa-editor { position: sticky; left: 13px; max-width: calc(100cqw - 26px); padding: 4px 0; }
    @media (max-width: 575.98px) {
        .wa-page .card-body { padding: 16px; }
        .wa-page .wa-actions .btn { width: 100%; }
    }
</style>
