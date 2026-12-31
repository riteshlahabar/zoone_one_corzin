{{-- For lodging.facilities. Included inside the page's own <style>. The icons are characters of
     the Font Awesome file the panels use; it is fetched only when a page shows one. --}}
@font-face{font-family:'Font Awesome 6 Free';font-style:normal;font-weight:900;font-display:block;src:url('{{ asset('assets/fonts/font-awesome/fa-solid-900.woff2') }}') format('woff2')}
.ldg-facilities{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;margin:0;padding:0;list-style:none}
.ldg-facilities li{display:flex;align-items:center;gap:10px;min-width:0;padding:9px 12px 9px 9px;border:1px solid var(--line);border-radius:14px;background:var(--white);font-size:13px;font-weight:700;line-height:1.35;color:var(--navy);overflow-wrap:anywhere}
.ldg-facilities span{flex:none;display:grid;place-items:center;width:36px;height:36px;border-radius:50%;background:var(--purple-soft);color:var(--purple);font-size:15px}
.ldg-facilities .fa-solid{font-family:'Font Awesome 6 Free';font-style:normal;font-weight:900;line-height:1}
/* The facilities of one room type with their heading, which looks like the one of the whole lodge. */
.ldg-roomfacts{min-width:0}
.ldg-roomfacts :is(h4,h5){margin:0 0 10px;font-family:var(--font-display);font-size:15px;color:var(--navy)}
/* Phones: two in a row while the longest usual word, such as Housekeeping, fits; else one. */
@media(max-width:480px){
    .ldg-facilities{grid-template-columns:repeat(auto-fill,minmax(132px,1fr));gap:8px}
    .ldg-facilities li{gap:7px;padding:7px;font-size:12px}
    .ldg-facilities span{width:28px;height:28px;font-size:13px}
}
