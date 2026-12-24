{{-- Tones come from zooneone-panel.css (.tone-*), so dark mode follows. --}}
<style>
    .tview-scroll { padding: 12px 16px 16px; }
    .tview-grid { width: 100%; min-width: calc(104px + var(--slots) * 100px); table-layout: fixed; border-collapse: separate; border-spacing: 5px; }
    .tview-grid th { font-weight: 600; text-align: center; vertical-align: middle; color: var(--panel-head-text); }
    .tview-grid th small { display: block; margin-top: 2px; font-size: 12px; font-weight: 400; color: var(--panel-muted); }
    .tview-grid thead th { padding: 8px 2px; border-radius: 8px; line-height: 1.3; font-variant-numeric: tabular-nums; background: var(--panel-head); }
    .tview-grid thead th.is-now, .tview-grid thead th.is-now small { color: #fff; }
    .tview-grid thead th.is-now { background: var(--theme-default); }
    .tview-grid .tview-name { width: 104px; background: linear-gradient(var(--panel-head), var(--panel-head)), var(--white, #fff); }
    .tview-grid :is(.tview-name, tbody th) { position: sticky; left: 0; z-index: 1; }
    /* Hides what scrolls past in the box's own padding. */
    .tview-grid :is(.tview-name, tbody th)::before { content: ""; position: absolute; top: 0; bottom: 0; right: 100%; width: 20px; background: var(--white, #fff); }
    .tview-grid tbody th span { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow: hidden; }
    .tview-grid tbody th { padding-left: 6px; text-align: left; line-height: 1.2; overflow-wrap: anywhere; background: var(--white, #fff); }
    .tview-grid td { padding: 0; }

    .tview-slot { position: relative; display: flex; align-items: center; justify-content: center; gap: 7px; height: 44px; margin: 0; border: 1.5px solid transparent; border-radius: 9px; font-size: 13px; font-weight: 500; letter-spacing: .2px; }
    .tview-slot > i { font-size: 16px; }
    .tview-slot input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .tview-slot:has(input:focus-visible) { outline: 3px solid var(--theme-default); outline-offset: 2px; }
    .tview-slot:has(input:disabled) { opacity: .55; }
    .tview-box { display: grid; place-items: center; flex: none; width: 18px; height: 18px; border: 2px solid currentColor; border-radius: 4px; background: var(--white, #fff); }
    .tview-box i { font-size: 11px; color: #fff; }
    .tview-slot.is-free { color: #256b1f; background: rgba(101, 193, 92, .11); border-color: #8cc986; }
    .tview-slot.is-free:hover { background: rgba(101, 193, 92, .22); }
    .tview-slot.is-booked { color: #fff; background: #6558f0; }
    .tview-slot.is-walkin { color: #8a5200; background: rgba(255, 184, 41, .2); border-color: #c77700; }
    .tview-slot.is-walkin .tview-box { background: #c77700; border-color: #c77700; }
    .tview-slot.is-closed { color: #5b6075; background: rgba(91, 96, 117, .1); border: 1.5px dashed #9a9eae; }
    .tview-slot.is-over { font-weight: 400; color: #6c7083; }
    .tview-slot.is-over:has(i) { background: rgba(91, 96, 117, .1); }
    body.dark-only .tview-slot.is-free { color: #8ddb85; }
    body.dark-only .tview-slot.is-walkin { color: #ffc85c; }
    body.dark-only .tview-slot:is(.is-closed, .is-over) { color: #c3c6d4; }

    .tview-tables { display: grid; grid-template-columns: repeat(auto-fill, minmax(205px, 1fr)); gap: 16px; margin: 0; padding: 20px; list-style: none; }
    .tview-tables li { display: flex; flex-direction: column; align-items: center; gap: 4px; min-width: 0; padding: 14px 12px 6px; border: 1px solid var(--panel-line); border-radius: 12px; }
    .tview-tables h6 { max-width: 100%; margin: 0; font-size: 16px; font-weight: 500; line-height: 1.3; text-align: center; overflow-wrap: anywhere; }
    .tview-tables p { margin: 0; font-size: 13px; color: var(--panel-muted); }
    .tview-tables .badge { margin-bottom: 6px; }
    .tview-tables .badge i { margin-right: 4px; }
    .tview-switch { display: flex; align-items: center; justify-content: center; gap: 10px; align-self: stretch; min-height: 46px; margin: auto 0 0; padding: 0; border-top: 1px solid var(--panel-line); font-weight: 500; cursor: pointer; }
    .tview-switch .form-check-input { flex: none; float: none; width: 42px; height: 24px; margin: 0; cursor: pointer; }
    .tview-switch .form-check-input:not(:checked) { background-color: #7d8192; background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e"); border-color: #7d8192; }
    .tview-switch .form-check-input:focus-visible { outline: 3px solid var(--theme-default); outline-offset: 2px; }
    .tview-switch span { min-width: 50px; }

    .tview-art { width: 100%; height: 112px; }
    .tview-art text { font-weight: 600; fill: var(--tone-text); }
    .tview-chair { fill: var(--white, #fff); stroke: var(--tone); stroke-width: 2; }
    .tview-top { fill: var(--tone-soft); stroke: var(--tone); stroke-width: 2.5; }
    .tview-art.tone-primary :is(.tview-chair, .tview-top) { fill: var(--tone); stroke: #4a3dd0; }
    .tview-art.tone-primary text { fill: #fff; }
    .tview-art.tone-warning .tview-chair { fill: #e89a1c; }
    .tview-art.tone-warning .tview-top { fill: rgba(255, 184, 41, .55); }
    .tview-art.tone-secondary .tview-top { stroke-dasharray: 5 4; }

    .tview-toast { position: fixed; left: 50%; bottom: 20px; z-index: 1050; width: max-content; max-width: calc(100vw - 32px); padding: 12px 18px; border-radius: 8px; color: #fff; background: #2c323f; box-shadow: 0 10px 30px rgba(0, 0, 0, .25); transform: translateX(-50%); opacity: 0; visibility: hidden; }
    .tview-toast.is-failed { background: #c62f25; }
    .tview-toast.is-shown { opacity: 1; visibility: visible; }
    @media (prefers-reduced-motion: no-preference) { .tview-toast { transition: opacity .2s; } }

    @media (max-width: 1199.98px) {
        .tview-grid { min-width: calc(72px + var(--slots) * 72px); }
        .tview-grid .tview-name { width: 72px; }
        .tview-slot { flex-direction: column; gap: 3px; height: 50px; font-size: 12px; }
        .tview-slot .tview-walk { display: none; }
    }
    @media (max-width: 575.98px) {
        .tview-scroll { padding: 6px; }
        .tview-grid { min-width: calc(var(--name) + var(--slots) * 44px); border-spacing: 2px 3px; }
        .tview-grid .tview-name { width: var(--name); }
        .tview-grid thead th { padding: 6px 0; font-size: 12.5px; border-radius: 6px; }
        .tview-grid .tview-to { display: none; }
        .tview-grid th small { font-size: 11px; }
        .tview-grid tbody th { padding-left: 2px; font-size: 14px; }
        .tview-slot { font-size: 11px; letter-spacing: 0; border-radius: 7px; }
        .tview-slot > i { font-size: 15px; }
        .tview-box { width: 17px; height: 17px; }
        .tview-tables { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; padding: 12px; }
        .tview-tables li { padding: 10px 6px 2px; }
        .tview-art { height: 92px; }
    }
</style>
