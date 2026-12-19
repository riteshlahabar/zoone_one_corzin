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
    @media (max-width: 575.98px) {
        .slot-cal { gap: 3px; }
        .slot-cal-day { min-height: 54px; padding: 4px 1px; }
        .slot-cal-day small { font-size: 10px; }
    }
</style>
