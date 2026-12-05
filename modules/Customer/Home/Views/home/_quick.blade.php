{{--
    The four value-proposition strip under the banner. Static copy, no links —
    the design has none here either, so nothing is faked.
    `.qicon` comes from the shell's chrome.
--}}
@push('styles')
    <style>
        .quick{padding:19px 0;border-bottom:1px solid var(--line)}
        .quickgrid{display:grid;grid-template-columns:repeat(4,1fr)}
        .quickitem{display:flex;align-items:center;gap:12px;padding:5px 20px;border-right:1px solid var(--line)}
        .quickitem:first-child{padding-left:0}
        .quickitem:last-child{border:0}
        .quickitem strong{display:block;font-size:13px}
        .quickitem small{display:block;font-size:12px;color:var(--muted)}
        @media(max-width:760px){
            .quickgrid{grid-template-columns:repeat(2,1fr);gap:13px}
            .quickitem{padding:4px 8px;border:0}
            .quickitem:first-child{padding-left:8px}
            .quickitem strong{font-size:12px}
            .quickitem small{font-size:11px}
        }
    </style>
@endpush

<div class="quick">
    <div class="wrap quickgrid">
        <div class="quickitem">
            <span class="qicon" aria-hidden="true">&#8982;</span>
            <div><strong>Discover nearby</strong><small>Places and local businesses</small></div>
        </div>
        <div class="quickitem">
            <span class="qicon" aria-hidden="true">&#9635;</span>
            <div><strong>Shop across stores</strong><small>Products from local sellers</small></div>
        </div>
        <div class="quickitem">
            <span class="qicon" aria-hidden="true">&#10035;</span>
            <div><strong>Book local services</strong><small>Find help around you</small></div>
        </div>
        <div class="quickitem">
            <span class="qicon" aria-hidden="true">&#65285;</span>
            <div><strong>Local offers</strong><small>Deals in your area</small></div>
        </div>
    </div>
</div>
