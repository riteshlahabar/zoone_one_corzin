{{-- Shared by the email and the WhatsApp code screens: the flash banner, the code box and the link buttons. --}}
<style>
    /* The two things the password form has no use for. */
    .otp-screen .otp-flash {
        border-radius: 12px;
        padding: 13px 15px;
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 16px;
        background: rgba(22, 134, 91, .10);
        color: #16865b;
    }

    .otp-screen .otp-code {
        letter-spacing: .55em;
        font-size: 22px;
        font-weight: 700;
        text-align: center;
    }

    .otp-screen .otp-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 18px;
        margin-top: 14px;
    }

    .otp-screen .linkish {
        background: none;
        border: 0;
        padding: 0;
        font: inherit;
        font-size: 12px;
        font-weight: 700;
        color: var(--brand, #e8552a);
        cursor: pointer;
        text-decoration: underline;
    }

    .otp-screen .linkish:disabled {
        opacity: .55;
        cursor: default;
    }
</style>
