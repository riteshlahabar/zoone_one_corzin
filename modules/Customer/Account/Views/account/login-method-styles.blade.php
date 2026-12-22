{{-- The Mobile number | Email switch and the code step on the Sign in tab. --}}
@push('styles')
    <style>
        #account-login .method-switch {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            border: 0;
            padding: 0;
            margin: 0 0 18px;
        }

        #account-login .method {
            position: relative;
            display: grid;
            place-items: center;
            min-height: 44px;
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            background: var(--white);
            color: var(--muted);
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
        }

        #account-login .method input {
            position: absolute;
            opacity: 0;
            inset: 0;
            margin: 0;
            cursor: pointer;
        }

        #account-login .method.active {
            border-color: var(--purple);
            background: var(--purple-soft);
            color: var(--purple);
        }

        #account-login .method:has(input:focus-visible) {
            outline: 2px solid var(--purple);
            outline-offset: 2px;
        }

        #account-login .sent-to {
            font-size: 13px;
            color: var(--muted);
            line-height: 1.6;
            margin: 0 0 14px;
        }

        #account-login .sent-to b {
            color: var(--navy);
        }

        #account-login .countdown {
            font-variant-numeric: tabular-nums;
        }

        #account-login .otp-actions {
            justify-content: space-between;
        }

        #account-login .otp-actions .linkish {
            min-height: 32px;
            font-size: 13px;
        }

        #account-login .create-account {
            margin-top: 10px;
            width: 100%;
        }
    </style>
@endpush
