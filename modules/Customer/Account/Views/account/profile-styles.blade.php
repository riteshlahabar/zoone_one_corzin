{{-- Page CSS for the account profile screen. --}}
@push('styles')
    <style>
        /* Page CSS for the profile screen. The rail, the page head and the panel
           stack come from the shared `account.sidebar` partial; the shell owns
           .panel, .field, .btn, .req and .field-error. */
        .profilegrid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 16px;
            align-items: start;
        }

        .formgrid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 14px;
        }

        .pwgrid {
            margin-top: 14px;
        }

        .subhead {
            font-family: var(--font-display);
            font-size: 15px;
            color: var(--navy);
            border-top: 1px solid var(--line);
            padding-top: 16px;
            margin-top: 4px;
        }

        .phonerow {
            display: flex;
            gap: 8px;
        }

        .prefix {
            height: 46px;
            min-width: 62px;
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

        .savebar {
            display: flex;
            justify-content: flex-end;
            gap: 9px;
            border-top: 1px solid var(--line);
            padding-top: 15px;
            margin-top: 4px;
        }

        .notice {
            background: var(--purple-soft);
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            padding: 13px;
            font-size: 13px;
            color: var(--muted);
            line-height: 1.6;
            margin: 14px 0 0;
        }

        .notice b {
            color: var(--purple);
        }

        .sideitem {
            display: flex;
            gap: 10px;
            align-items: center;
            padding: 13px 0;
            border-top: 1px solid var(--line);
        }

        .sideitem:first-of-type {
            border-top: 0;
            padding-top: 0;
        }

        .ico {
            height: 34px;
            width: 34px;
            min-width: 34px;
            border-radius: 10px;
            background: var(--purple-soft);
            color: var(--purple);
            display: grid;
            place-items: center;
            font-size: 15px;
        }

        .sideitem strong {
            display: block;
            font-size: 13px;
            color: var(--navy);
        }

        .sideitem small {
            display: block;
            font-size: 12px;
            color: var(--muted);
            margin-top: 4px;
            line-height: 1.45;
            word-break: break-word;
        }

        .sideitem .textlink {
            margin-left: auto;
        }

        @media (max-width: 1050px) {
            .profilegrid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 620px) {
            .formgrid {
                grid-template-columns: 1fr;
            }

            .savebar .btn {
                flex: 1;
            }
        }
    </style>
@endpush
