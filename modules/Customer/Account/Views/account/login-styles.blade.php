{{-- Page CSS for the sign-in / create-account screen. --}}
@push('styles')
    <style>
        /* Page CSS for the sign-in screen. Every colour is a token; the shell's
           .btn, .field, .req, .field-error and .kicker primitives are reused
           as-is rather than restated. */
        #account-login,
        #account-otp-login {
            min-height: 60vh;
            background: linear-gradient(120deg, var(--surface) 0%, var(--purple-soft) 55%, var(--orange-soft) 100%);
            padding: 48px 22px 64px;
            display: grid;
            place-items: center;
        }

        .authshell {
            width: min(1040px, 100%);
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        #account-login .visual,
        #account-otp-login .visual {
            background: linear-gradient(145deg, var(--navy), #2B2375 65%, var(--purple));
            padding: 42px;
            color: var(--white);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 32px;
        }

        #account-login .visual h1,
        #account-otp-login .visual h1 {
            font-family: var(--font-display);
            font-size: 34px;
            line-height: 1.15;
            letter-spacing: -1.1px;
            margin: 14px 0;
        }

        #account-login .visual p,
        #account-otp-login .visual p {
            font-size: 14px;
            color: rgba(255, 255, 255, .82);
            line-height: 1.8;
            max-width: 350px;
            margin: 0;
        }

        #account-login .visual .kicker,
        #account-otp-login .visual .kicker {
            color: var(--orange-soft);
        }

        .perks {
            display: grid;
            gap: 13px;
            margin-top: 34px;
        }

        .perk {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 13px;
            color: rgba(255, 255, 255, .92);
        }

        .perk i {
            height: 32px;
            width: 32px;
            min-width: 32px;
            border-radius: 10px;
            background: rgba(255, 255, 255, .09);
            display: grid;
            place-items: center;
            font-style: normal;
            color: var(--orange-soft);
        }

        .visual-foot {
            color: rgba(255, 255, 255, .72);
            font-size: 12px;
            line-height: 1.6;
        }

        .formside {
            padding: 42px 46px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .formtop h2 {
            font-family: var(--font-display);
            font-size: 26px;
            letter-spacing: -.6px;
            color: var(--navy);
            margin: 0 0 8px;
        }

        .formtop p {
            font-size: 14px;
            color: var(--muted);
            margin: 0 0 22px;
            line-height: 1.6;
        }

        .tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            padding: 4px;
            margin-bottom: 22px;
        }

        .tab {
            border: 0;
            border-radius: 10px;
            padding: 11px;
            background: transparent;
            color: var(--muted);
            font-size: 13px;
            font-weight: 800;
        }

        .tab.active {
            background: var(--white);
            color: var(--purple);
            box-shadow: var(--shadow-sm);
        }

        .phonerow {
            display: flex;
            gap: 8px;
        }

        .prefix {
            height: 46px;
            min-width: 68px;
            display: grid;
            place-items: center;
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            background: var(--surface);
            font-size: 14px;
            color: var(--muted);
        }

        .phonerow input {
            flex: 1;
            min-width: 0;
        }

        .hint {
            display: block;
            font-size: 12px;
            color: var(--muted);
            margin-top: 6px;
            line-height: 1.5;
        }

        .checkline {
            display: flex;
            gap: 9px;
            align-items: center;
            font-size: 13px;
            color: var(--muted);
            margin: 2px 0 16px;
        }

        .checkline input {
            width: 16px;
            height: 16px;
        }

        .submit {
            width: 100%;
        }

        .terms {
            font-size: 12px;
            color: var(--muted);
            line-height: 1.7;
            margin: 16px 0 0;
        }

        .terms b {
            color: var(--purple);
        }

        /*
         * The code-login link lives inside this paragraph and inherited its
         * muted grey, so the one route past a forgotten password read as plain
         * text. It is the only way in for a customer who never set a password,
         * so it is underlined as well as coloured — colour alone is not a
         * click affordance, and not everyone sees it.
         */
        .terms a {
            color: var(--purple);
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
            text-decoration-thickness: 1.5px;
        }

        .terms a:hover,
        .terms a:focus-visible {
            color: var(--navy);
            text-decoration-thickness: 2px;
        }

        .terms a:focus-visible {
            outline: 2px solid var(--purple);
            outline-offset: 3px;
            border-radius: 3px;
        }

        @media (max-width: 860px) {
            .authshell {
                grid-template-columns: 1fr;
                max-width: 540px;
            }

            /* Stacked, the panel sits above the form: it shrinks to a short
               brand band so the form is on the first screen. */
            #account-login .visual,
            #account-otp-login .visual {
                padding: 16px 26px;
            }

            #account-login .visual h1,
            #account-otp-login .visual h1 {
                font-size: 18px;
                line-height: 1.3;
                letter-spacing: -.4px;
                margin: 0;
            }

            #account-login .visual :is(.kicker, p, .perks),
            #account-otp-login .visual :is(.kicker, p, .perks),
            .visual-foot {
                display: none;
            }

            .formside {
                padding: 30px 26px;
            }
        }

        @media (max-width: 520px) {
            #account-login,
            #account-otp-login {
                padding: 14px 13px 40px;
            }

            #account-login .visual,
            #account-otp-login .visual {
                padding: 12px 20px;
            }

            #account-login .visual h1,
            #account-otp-login .visual h1 {
                font-size: 16px;
            }

            .formside {
                padding: 20px 20px 26px;
            }

            .formtop h2 {
                font-size: 23px;
                margin-bottom: 4px;
            }

            .formtop p,
            .tabs {
                margin-bottom: 16px;
            }
        }
    </style>
@endpush
