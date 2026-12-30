<style>
    .slot-cal { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; }
    .slot-cal-head { text-align: center; font-size: 12px; font-weight: 600; }
    .slot-cal-day { min-height: 62px; padding: 6px 4px; border: 1px solid rgba(115, 102, 255, .2); border-radius: 8px; background: transparent; color: inherit; text-align: center; }
    .slot-cal-day strong, .slot-cal-day small { display: block; }
    .slot-cal-day small { font-size: 11px; }
    .slot-cal-day:disabled { opacity: .4; }
    .slot-cal-day.has-slots { background: rgba(84, 186, 74, .14); border-color: #54ba4a; }
    .slot-cal-day.all-off { background: rgba(255, 170, 5, .14); border-color: #ffaa05; }
    .slot-cal-day.in-range { box-shadow: inset 0 0 0 2px rgba(115, 102, 255, .45); }
    .slot-cal-day.selected { box-shadow: inset 0 0 0 3px var(--theme-deafult, #7366ff); }
    .slot-cal-booked { color: #4b3fd1; font-weight: 600; }
    .slot-day:focus { outline: none; }
    .slot-day { scroll-margin-top: 90px; }
    .slot-booking + .slot-booking { margin-top: 6px; }
    .slot-break { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto; gap: 10px; align-items: start; margin-bottom: 10px; }
    .slot-break > .btn { margin-top: 32px; }
    .table .slot-tick { width: 26px; padding-right: 0; }
    .slot-tick .form-check-input { border-color: rgba(115, 102, 255, .6); }
    .slot-tick .form-check-input:not(:checked) { background-color: #fff; }
    .slot-tick-label { display: none; }
    @media (max-width: 575.98px) {
        .slot-table, .slot-table thead, .slot-table tbody { display: block; }
        .slot-table thead th:not(.slot-tick) { display: none; }
        .slot-table tr { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; padding: 8px 0; border-bottom: 1px solid rgba(115, 102, 255, .2); }
        .slot-table td.slot-tick { width: 34px; }
        .slot-table th.slot-tick { grid-column: 1 / -1; width: auto; border: 0; padding: 4px 2px; }
        .slot-tick-label { display: inline; margin-left: 6px; }
        .slot-table td { border: 0; padding: 4px 2px; }
        .slot-table .slot-switch { grid-column: 1 / 3; }
        .slot-table td[colspan] { grid-column: 1 / -1; }
        .slot-table .slot-booked { grid-column: 1 / -1; grid-row: 2; }
        .slot-cal { gap: 3px; }
        .slot-cal-day { min-height: 54px; padding: 4px 1px; }
        .slot-cal-day small { font-size: 10px; }
    }
</style>
