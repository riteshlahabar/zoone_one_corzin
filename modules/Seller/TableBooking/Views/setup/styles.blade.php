<style>
    .tslot-cal { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; }
    .tslot-cal-head { text-align: center; font-size: 12px; font-weight: 600; }
    .tslot-cal-day { min-height: 62px; padding: 6px 4px; border: 1px solid rgba(115, 102, 255, .2); border-radius: 8px; background: transparent; color: inherit; text-align: center; }
    .tslot-cal-day strong, .tslot-cal-day small { display: block; }
    .tslot-cal-day small { font-size: 11px; }
    .tslot-cal-day .tslot-cal-booked { color: #7366ff; font-weight: 600; }
    .tslot-cal-day:disabled { opacity: .4; }
    .tslot-cal-day.has-slots { background: rgba(84, 186, 74, .14); border-color: #54ba4a; }
    .tslot-cal-day.all-off { background: rgba(255, 170, 5, .14); border-color: #ffaa05; }
    .tslot-cal-day.closed { background: rgba(252, 74, 74, .1); border-color: #fc4a4a; }
    .tslot-cal-day.in-range { box-shadow: inset 0 0 0 2px rgba(115, 102, 255, .45); }
    .tslot-cal-day.selected { box-shadow: inset 0 0 0 3px var(--theme-deafult, #7366ff); }
    .tslot-break { display: grid; grid-template-columns: 1fr 1fr auto; gap: 8px; align-items: end; margin-bottom: 8px; }
    .table .slot-tick { width: 26px; padding-right: 0; }
    .slot-tick .form-check-input { border-color: rgba(115, 102, 255, .6); }
    .slot-tick .form-check-input:not(:checked) { background-color: #fff; }
    @media (max-width: 575.98px) {
        .tslot-cal { gap: 3px; }
        .tslot-cal-day { min-height: 54px; padding: 4px 1px; }
        .tslot-cal-day small { font-size: 10px; }
    }
</style>
