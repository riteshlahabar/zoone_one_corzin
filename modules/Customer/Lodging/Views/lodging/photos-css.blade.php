{{-- For lodging.photos. Included inside the page's own <style>. --}}
.ldg-shots{position:relative;min-width:0}
.ldg-strip{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;border-radius:14px;scrollbar-width:none}
.ldg-strip::-webkit-scrollbar{display:none}
.ldg-strip:focus-visible{outline:3px solid #9D8AD8;outline-offset:2px}
.ldg-strip img{flex:0 0 100%;width:100%;height:158px;object-fit:cover;scroll-snap-align:start;background:var(--bg)}
.ldg-shots button{position:absolute;top:50%;width:34px;height:34px;margin-top:-17px;padding:0;border:0;border-radius:50%;background:rgba(255,255,255,.92);color:var(--navy);font-size:18px;line-height:1;box-shadow:0 3px 10px #17194b33}
.ldg-shots .ldg-prev{left:8px}
.ldg-shots .ldg-next{right:8px}
@media(max-width:700px){.ldg-strip img{height:180px}.ldg-shots button{width:40px;height:40px;margin-top:-20px}}
