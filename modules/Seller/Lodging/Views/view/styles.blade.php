{{-- Tones come from zooneone-panel.css (.tone-*), so dark mode follows. The
     cards and the message at the foot look as those of the Table view. --}}
<style>
    .rview-day { display: flex; flex-wrap: wrap; align-items: end; gap: 14px 24px; }
    .rview-day > div { width: 230px; }
    .rview-day > p { flex: 1 1 320px; }

    .rview-rooms { display: grid; grid-template-columns: repeat(auto-fill, minmax(205px, 1fr)); gap: 16px; margin: 0; padding: 20px; list-style: none; }
    .rview-rooms li { display: flex; flex-direction: column; align-items: center; gap: 4px; min-width: 0; padding: 14px 12px 6px; border: 1px solid var(--panel-line); border-radius: 12px; }
    .rview-rooms li.is-waiting { border: 1.5px dashed #c77700; background: rgba(255, 184, 41, .08); }
    .rview-rooms h6 { max-width: 100%; margin: 0; font-size: 16px; font-weight: 500; line-height: 1.3; text-align: center; overflow-wrap: anywhere; }
    .rview-rooms .badge i { margin-right: 4px; }
    .rview-line { display: flex; flex-wrap: wrap; align-items: center; align-content: center; justify-content: center; gap: 2px 8px; max-width: 100%; min-height: 48px; margin: 2px 0 6px; font-size: 13px; line-height: 1.35; text-align: center; color: var(--panel-muted); }
    .rview-line a { max-width: 100%; overflow-wrap: anywhere; text-decoration: underline; }
    .rview-line .btn { min-height: 36px; padding: 6px 16px; }
    .rview-line .btn-outline-success { color: #256b1f; border-color: #8cc986; }
    .rview-line .btn-outline-warning { color: #8a5200; border-color: #c77700; }
    .rview-line :is(.btn-outline-success, .btn-outline-warning):is(:hover, :active) { color: #fff; }
    .rview-line .btn-outline-success:is(:hover, :active) { background: #256b1f; border-color: #256b1f; }
    .rview-line .btn-outline-warning:is(:hover, :active) { background: #8a5200; border-color: #8a5200; }
    body.dark-only .rview-line .btn-outline-success:not(:hover) { color: #8ddb85; }
    body.dark-only .rview-line .btn-outline-warning:not(:hover) { color: #ffc85c; }

    .rview-switch { display: flex; align-items: center; justify-content: center; gap: 10px; align-self: stretch; min-height: 46px; margin: auto 0 0; padding: 0; border-top: 1px solid var(--panel-line); font-weight: 500; cursor: pointer; }
    .rview-switch:has(input:disabled) { opacity: .55; cursor: default; }
    .rview-switch .form-check-input { flex: none; float: none; width: 42px; height: 24px; margin: 0; cursor: pointer; }
    .rview-switch .form-check-input:not(:checked) { background-color: #7d8192; background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e"); border-color: #7d8192; }
    .rview-switch .form-check-input:focus-visible { outline: 3px solid var(--theme-default); outline-offset: 2px; }
    .rview-switch span { min-width: 50px; }

    .rview-art { width: 100%; height: 112px; }
    .rview-art text { font-weight: 600; fill: var(--tone-text); }
    .rview-wall { fill: none; stroke: var(--tone); stroke-width: 2; opacity: .5; }
    .rview-door { fill: none; stroke: var(--tone); stroke-width: 1.5; opacity: .5; }
    .rview-bed { fill: var(--white, #fff); stroke: var(--tone); stroke-width: 2.5; }
    .rview-pillow { fill: var(--white, #fff); stroke: var(--tone); stroke-width: 1.5; }
    .rview-cover { fill: var(--tone-soft); stroke: var(--tone); stroke-width: 1.5; }
    .rview-art.tone-primary .rview-cover { fill: var(--tone); }
    .rview-art.tone-primary text { fill: #fff; }
    .rview-art.tone-warning .rview-cover { fill: rgba(255, 184, 41, .55); }
    .rview-art.tone-secondary .rview-wall { stroke-dasharray: 5 4; }

    .rview-toast { position: fixed; left: 50%; bottom: 20px; z-index: 1050; width: max-content; max-width: calc(100vw - 32px); padding: 12px 18px; border-radius: 8px; color: #fff; background: #2c323f; box-shadow: 0 10px 30px rgba(0, 0, 0, .25); transform: translateX(-50%); opacity: 0; visibility: hidden; }
    .rview-toast.is-failed { background: #c62f25; }
    .rview-toast.is-shown { opacity: 1; visibility: visible; }
    @media (prefers-reduced-motion: no-preference) { .rview-toast { transition: opacity .2s; } }

    @media (max-width: 575.98px) {
        .rview-day > div { width: 100%; }
        .rview-rooms { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; padding: 12px; }
        .rview-rooms li { padding: 10px 6px 2px; }
        .rview-art { height: 92px; }
        .rview-line .btn { min-height: 40px; }
    }
</style>
