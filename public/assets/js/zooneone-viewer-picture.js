/* The picture inside the viewer popup (zooneone-viewer.js): fitted to the space it
   has, then zoomed, rotated and moved. Knows nothing about titles, links or PDFs. */
(function () {
    'use strict';

    if (window.ZoonePicture) { return; }

    var MAX_ZOOM = 6;

    /**
     * stage: the box the picture is shown in. onChange(zoom, isSmallest, isLargest)
     * is told whenever the size changes.
     */
    window.ZoonePicture = function (stage, onChange) {
        var img = null;
        var zoom = 1;
        var turn = 0;

        function layout() {
            if (!img || !img.naturalWidth) { return; }

            var sideways = turn % 180 !== 0;
            var wide = sideways ? img.naturalHeight : img.naturalWidth;
            var tall = sideways ? img.naturalWidth : img.naturalHeight;
            var box = stage.getBoundingClientRect();
            var scale = Math.min(box.width / wide, box.height / tall, 1) * zoom;
            // The point in the middle stays in the middle.
            var midX = (stage.scrollLeft + box.width / 2) / stage.scrollWidth;
            var midY = (stage.scrollTop + box.height / 2) / stage.scrollHeight;

            img.parentNode.style.width = Math.floor(wide * scale) + 'px';
            img.parentNode.style.height = Math.floor(tall * scale) + 'px';
            img.style.width = img.naturalWidth * scale + 'px';
            img.style.height = img.naturalHeight * scale + 'px';
            img.style.transform = 'translate(-50%, -50%) rotate(' + turn + 'deg)';
            stage.scrollLeft = midX * stage.scrollWidth - box.width / 2;
            stage.scrollTop = midY * stage.scrollHeight - box.height / 2;
            stage.classList.toggle('is-zoomed', zoom > 1);
            onChange(zoom, zoom <= 1, zoom >= MAX_ZOOM);
        }

        function setZoom(to) {
            zoom = Math.min(MAX_ZOOM, Math.max(1, to));
            layout();
        }

        /** Mouse only: a finger already scrolls the zoomed picture. */
        function startDrag(event) {
            if (event.pointerType !== 'mouse' || event.button !== 0 || zoom <= 1) { return; }
            var from = { x: event.clientX + stage.scrollLeft, y: event.clientY + stage.scrollTop };
            var move = function (e) {
                stage.scrollLeft = from.x - e.clientX;
                stage.scrollTop = from.y - e.clientY;
            };
            event.preventDefault();
            document.addEventListener('pointermove', move);
            document.addEventListener('pointerup', function () { document.removeEventListener('pointermove', move); }, { once: true });
        }

        stage.addEventListener('dblclick', function () { setZoom(zoom > 1 ? 1 : 2.5); });
        stage.addEventListener('pointerdown', startDrag);

        return {
            layout: layout,
            zoomBy: function (factor) { setZoom(zoom * factor); },
            rotate: function () { turn += 90; layout(); },
            clear: function () {
                img = null;
                stage.classList.remove('is-zoomed');
                stage.replaceChildren();
            },
            /** answered(true|false) is called once the picture has arrived, or could not. */
            show: function (address, alt, answered) {
                var canvas = document.createElement('div');
                canvas.className = 'zv-canvas';
                canvas.style.visibility = 'hidden';     // not at full size while it is still arriving
                zoom = 1;
                turn = 0;
                img = new Image();
                img.alt = alt;
                img.draggable = false;
                img.onload = function () { answered(true); layout(); canvas.style.visibility = ''; };
                img.onerror = function () { answered(false); };
                img.src = address;
                canvas.appendChild(img);
                stage.replaceChildren(canvas);
            }
        };
    };
})();
