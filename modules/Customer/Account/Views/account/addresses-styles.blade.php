{{-- Page CSS for the address book screen and its modal. --}}
@push('styles')
    <style>
        /* Page CSS for the address book. The rail, the page head and the hero come
           from the shared `account.sidebar` partial; the shell owns .panel,
           .field, .btn, .req, .field-error and .kicker. */
        .heroicon {
            height: 50px;
            width: 50px;
            min-width: 50px;
            border-radius: var(--radius-sm);
            background: rgba(255, 255, 255, .10);
            display: grid;
            place-items: center;
            font-size: 22px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-top: 16px;
        }

        .address {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius-md);
            padding: 18px;
            box-shadow: var(--shadow-sm);
        }

        .address-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
        }

        .type {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .type-icon {
            height: 36px;
            width: 36px;
            min-width: 36px;
            border-radius: 11px;
            background: var(--purple-soft);
            color: var(--purple);
            display: grid;
            place-items: center;
            font-size: 16px;
        }

        .type strong {
            font-size: 14px;
            color: var(--navy);
            display: block;
        }

        .type small {
            font-size: 12px;
            color: var(--muted);
            display: block;
            margin-top: 3px;
        }

        .defaultflag {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .5px;
            color: var(--green);
            background: rgba(22, 134, 91, .10);
            border-radius: 20px;
            padding: 6px 10px;
            white-space: nowrap;
        }

        .address-name {
            font-size: 14px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 6px;
        }

        .address p {
            font-size: 13px;
            color: var(--muted);
            line-height: 1.7;
            margin: 0;
        }

        .addressphone {
            font-size: 13px;
            color: var(--muted);
            margin-top: 8px;
        }

        .address-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            border-top: 1px solid var(--line);
            padding-top: 13px;
            margin-top: 14px;
        }

        .textbtn {
            background: none;
            border: 0;
            color: var(--purple);
            font-size: 12px;
            font-weight: 800;
            padding: 4px;
        }

        .textbtn.remove {
            color: var(--red);
        }

        .emptybook {
            text-align: center;
            padding: 38px 20px;
            margin-top: 16px;
            background: var(--white);
            border: 1px dashed var(--line);
            border-radius: var(--radius-md);
            color: var(--muted);
            font-size: 14px;
        }

        .emptybook strong {
            display: block;
            color: var(--navy);
            font-family: var(--font-display);
            font-size: 17px;
            margin-bottom: 7px;
        }

        .modalback {
            position: fixed;
            inset: 0;
            background: rgba(16, 22, 56, .5);
            z-index: 60;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal {
            width: min(580px, 100%);
            max-height: 90vh;
            overflow: auto;
            background: var(--white);
            border-radius: var(--radius-md);
            padding: 23px;
            box-shadow: var(--shadow);
        }

        .modalhead {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 17px;
        }

        .modalhead h2 {
            font-family: var(--font-display);
            font-size: 20px;
            color: var(--navy);
            margin: 0;
        }

        .close {
            border: 0;
            background: var(--surface);
            border-radius: 9px;
            height: 32px;
            width: 32px;
            font-size: 18px;
            color: var(--muted);
        }

        .formgrid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 12px;
        }

        .formgrid .full {
            grid-column: 1 / -1;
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

        .modalactions {
            display: flex;
            justify-content: flex-end;
            gap: 9px;
            border-top: 1px solid var(--line);
            padding-top: 15px;
        }

        @media (max-width: 860px) {
            .cards {
                grid-template-columns: 1fr;
            }

            .heroicon {
                display: none;
            }
        }

        @media (max-width: 620px) {
            .formgrid {
                grid-template-columns: 1fr;
            }

            .formgrid .full {
                grid-column: auto;
            }

            .modalactions .btn {
                flex: 1;
            }
        }
    </style>
@endpush
