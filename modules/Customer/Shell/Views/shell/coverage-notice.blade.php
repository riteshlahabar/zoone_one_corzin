{{-- `customer::shell.coverage-notice` — the standard no-coverage message.
     Built from the design's own tokens and its `.btn` chrome; no new token. --}}
<div>
    @if ($pincode !== null)
        <section class="coverage-notice" role="status" aria-live="polite">
            <div class="coverage-notice__inner">
                <span class="coverage-notice__icon" aria-hidden="true">&#8982;</span>
                <p class="coverage-notice__text">Sorry, no sellers deliver to <strong>{{ $pincode }}</strong> yet.</p>
                <button type="button" class="btn light coverage-notice__action"
                    onclick="window.scrollTo({ top: 0, behavior: 'smooth' }); Livewire.dispatch('open-location-panel')">
                    Change pincode
                </button>
            </div>
        </section>

        <style>
            .coverage-notice{background:var(--purple-soft);border-bottom:1px solid var(--line)}
            .coverage-notice__inner{max-width:1280px;margin:auto;padding-left:28px;padding-right:28px;display:flex;align-items:center;gap:12px;padding-top:14px;padding-bottom:14px;flex-wrap:wrap}
            .coverage-notice__icon{width:32px;height:32px;border-radius:10px;background:var(--white);color:var(--purple);display:grid;place-items:center;font-size:17px}
            .coverage-notice__text{margin:0;flex:1;min-width:200px;color:var(--ink);font-size:15px}
            .coverage-notice__text strong{color:var(--purple)}
            .coverage-notice__action{padding:10px 16px;font-size:13px}
        </style>
    @endif
</div>
