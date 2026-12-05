{{-- Page CSS for the account dashboard screen. --}}
@push('styles')
    <style>
        /* Page CSS for the account dashboard. The rail, the page head, the hero and
           the panel stack come from the shared `account.sidebar` partial; the shell
           owns .panel, .pill, .price, .textlink, .kicker and .btn. Only the two
           tone modifiers below touch .pill, and they set colour alone. */
        .datechip {
            font-size: 13px;
            color: var(--muted);
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            padding: 10px 13px;
            white-space: nowrap;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin: 18px 0;
        }

        .stat {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .stat-icon {
            height: 38px;
            width: 38px;
            min-width: 38px;
            border-radius: 11px;
            background: var(--purple-soft);
            color: var(--purple);
            display: grid;
            place-items: center;
            font-size: 16px;
        }

        .stat:nth-child(2) .stat-icon {
            background: var(--orange-soft);
            color: var(--orange-ink);
        }

        .stat:nth-child(3) .stat-icon {
            background: rgba(22, 134, 91, .10);
            color: var(--green);
        }

        .stat strong {
            font-family: var(--font-display);
            font-size: 22px;
            color: var(--navy);
            display: block;
            line-height: 1;
        }

        .stat small {
            font-size: 12px;
            color: var(--muted);
            display: block;
            margin-top: 5px;
        }

        .columns {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(250px, .8fr);
            gap: 15px;
            align-items: start;
        }

        .order {
            display: grid;
            grid-template-columns: 44px minmax(0, 1fr) auto;
            gap: 11px;
            align-items: center;
            padding: 13px 0;
            border-top: 1px solid var(--line);
        }

        .order:first-of-type {
            border-top: 0;
            padding-top: 0;
        }

        .ordericon {
            height: 42px;
            width: 44px;
            border-radius: 11px;
            background: var(--surface);
            display: grid;
            place-items: center;
            font-size: 18px;
            color: var(--purple);
        }

        .order strong {
            font-size: 14px;
            color: var(--navy);
            display: block;
        }

        .order small {
            font-size: 12px;
            color: var(--muted);
            display: block;
            margin-top: 4px;
            line-height: 1.55;
        }

        .order-right {
            text-align: right;
            display: grid;
            gap: 5px;
            justify-items: end;
        }

        .pill.tone-ok {
            background: rgba(22, 134, 91, .10);
            border-color: rgba(22, 134, 91, .28);
            color: var(--green);
        }

        .pill.tone-wait {
            background: var(--orange-soft);
            border-color: rgba(169, 106, 8, .28);
            color: var(--amber);
        }

        .pill.tone-off {
            background: var(--surface);
            border-color: var(--line);
            color: var(--muted);
        }

        .quick {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 9px;
        }

        .quick a {
            border: 1px solid var(--line);
            border-radius: 11px;
            padding: 12px 10px;
            display: flex;
            gap: 9px;
            align-items: center;
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
        }

        .quick a:hover {
            border-color: rgba(64, 33, 143, .28);
            background: var(--purple-soft);
            color: var(--purple);
        }

        .quick i {
            font-style: normal;
            font-size: 15px;
            color: var(--purple);
        }

        .emptyhint {
            font-size: 13px;
            color: var(--muted);
            line-height: 1.65;
            margin: 0;
        }

        @media (max-width: 1050px) {
            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .columns {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 620px) {
            .datechip {
                display: none;
            }

            .accounthero {
                flex-direction: column;
                align-items: flex-start;
            }

            .order {
                grid-template-columns: 38px minmax(0, 1fr);
            }

            .order-right {
                grid-column: 1 / -1;
                justify-items: start;
                text-align: left;
            }

            .quick {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush
