{{-- Page CSS for the shared account rail and its two-column shell. Pushed from here so the three account screens carry one copy, not three. --}}
@push('styles')
    <style>
        /* The account rail and the two-column shell the three account screens
           share. Neutrals, radii and shadows are tokens from tokens.css; the
           shell's own primitives (.panel, .field, .btn, .pill, .breadcrumb)
           are reused and never restated here. */
        .accountpage {
            background: var(--surface);
            padding: 0 0 64px;
        }

        .accountlayout {
            display: grid;
            grid-template-columns: 240px minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }

        .sidebar {
            background: var(--white);
            border: 1px solid var(--line);
            border-radius: var(--radius-md);
            padding: 17px 12px;
            position: sticky;
            top: var(--sticky-top);
        }

        .usercard {
            padding: 7px 9px 18px;
            border-bottom: 1px solid var(--line);
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .userpic {
            height: 44px;
            width: 44px;
            min-width: 44px;
            border-radius: var(--radius-sm);
            background: linear-gradient(135deg, var(--orange-soft), var(--purple-soft));
            display: grid;
            place-items: center;
            color: var(--purple);
            font-family: var(--font-display);
            font-size: 15px;
            font-weight: 800;
        }

        .usercard strong {
            font-size: 14px;
            color: var(--navy);
            display: block;
            word-break: break-word;
        }

        .usercard small {
            font-size: 12px;
            color: var(--muted);
            display: block;
            margin-top: 4px;
        }

        .navlabel {
            font-size: 11px;
            color: var(--muted);
            font-weight: 800;
            letter-spacing: 1.2px;
            padding: 17px 10px 8px;
        }

        .snav {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-radius: 10px;
            font-size: 14px;
            color: var(--muted);
            margin: 2px 0;
        }

        .snav .ic {
            width: 19px;
            text-align: center;
            font-size: 15px;
        }

        .snav:hover {
            background: var(--surface);
            color: var(--purple);
        }

        .snav.active {
            background: var(--purple-soft);
            color: var(--purple);
            font-weight: 800;
        }

        .snavbtn {
            width: 100%;
            border: 0;
            background: none;
            text-align: left;
            /* Not the `font` shorthand: it resets font-size to the parent and
               undoes .snav above, which left Sign out larger than the rest. */
            font-family: inherit;
            font-weight: inherit;
            color: inherit;
        }

        .logout {
            border-top: 1px solid var(--line);
            margin-top: 10px;
            padding-top: 10px;
        }

        .pagehead {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-bottom: 18px;
        }

        .pagehead h1 {
            font-family: var(--font-display);
            font-size: 30px;
            letter-spacing: -.8px;
            color: var(--navy);
            margin: 0 0 5px;
        }

        .pagehead p {
            font-size: 14px;
            color: var(--muted);
            margin: 0;
        }

        .accountbody {
            min-width: 0;
        }

        .panelstack {
            display: grid;
            gap: 15px;
        }

        .panelhead {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 16px;
        }

        .panelhead h2,
        .panelhead h3 {
            font-family: var(--font-display);
            font-size: 17px;
            color: var(--navy);
            margin: 0;
        }

        .sub {
            font-size: 13px;
            color: var(--muted);
            margin: 5px 0 0;
            line-height: 1.6;
        }

        .accounthero {
            background: linear-gradient(110deg, var(--navy), var(--purple));
            border-radius: var(--radius-md);
            padding: 21px 24px;
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .accounthero h2 {
            font-family: var(--font-display);
            font-size: 21px;
            margin: 7px 0 6px;
        }

        .accounthero p {
            font-size: 13px;
            color: rgba(255, 255, 255, .82);
            margin: 0;
            line-height: 1.6;
        }

        .accounthero .kicker {
            color: var(--orange-soft);
            margin-bottom: 0;
        }

        @media (max-width: 1050px) {
            .sidebar {
                position: static;
            }
        }

        @media (max-width: 860px) {
            .accountlayout {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            .sidebar {
                display: flex;
                overflow-x: auto;
                gap: 5px;
                padding: 9px;
            }

            .usercard,
            .navlabel,
            .logout {
                display: none;
            }

            .snav {
                white-space: nowrap;
                margin: 0;
            }

            .snav .ic {
                display: none;
            }

            .pagehead {
                flex-direction: column;
                align-items: flex-start;
            }

            .pagehead h1 {
                font-size: 25px;
            }
        }
    </style>
@endpush
