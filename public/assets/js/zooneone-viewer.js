/* ============================================================================
   ZooneOne — the one viewer for pictures and PDFs (both panels, storefront).
   ----------------------------------------------------------------------------
   Any link opens here, on the same page, when it carries data-viewer:

     <a href="/file" data-viewer="Aadhaar card — front">View</a>

     data-viewer          the title
     data-viewer-type     "pdf" for a PDF; a picture otherwise
     data-viewer-note     a second line (file name, size), optional
     data-viewer-group    links with the same group get previous / next
     data-viewer-items    or: a JSON list of picture addresses, for a gallery
                          that shows one picture at a time

   Buttons marked data-viewer-action inside the link's [data-viewer-scope]
   (Verify, Reject) are offered in the popup too; pressing one closes the popup
   and presses the real button.

   One click listener on the document, so links drawn later by Livewire work.
   The href stays a real address: without this script it opens as a page.
   ========================================================================== */
(function () {
    'use strict';

    if (window.ZooneViewer) { return; }

    var ICONS = {
        close: 'M6 6l12 12M18 6L6 18',
        prev: 'M15 5l-7 7 7 7',
        next: 'M9 5l7 7-7 7',
        out: 'M5 12h14',
        in: 'M5 12h14M12 5v14',
        rotate: 'M20 11a8 8 0 1 0-2.3 6.3M20 5v6h-6'
    };

    var dialog = null;      // built on first use, and again after wire:navigate swaps the body
    var el = {};
    var items = [];
    var index = 0;
    var picture = null;     // ZoonePicture: fit, zoom, rotate
    var opener = null;
    var loadId = 0;         // a slow answer for an item already left is ignored

    function button(name, label) {
        return '<button type="button" class="zv-btn" data-zv="' + name + '" aria-label="' + label + '" title="' + label + '">'
            + '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + ICONS[name] + '"/></svg></button>';
    }

    function build() {
        dialog = document.createElement('dialog');
        dialog.className = 'zv';
        dialog.setAttribute('aria-labelledby', 'zv-title');
        dialog.innerHTML = '<div class="zv-panel">'
            + '<div class="zv-head"><div class="zv-text"><h2 id="zv-title" class="zv-title"></h2><p class="zv-note"></p></div>'
            + '<span class="zv-count" aria-live="polite"></span>' + button('close', 'Close') + '</div>'
            + '<div class="zv-body"><div class="zv-stage"></div>'
            + '<div class="zv-state" role="status"><span class="zv-spin" aria-hidden="true"></span><p></p></div>'
            + button('prev', 'Previous') + button('next', 'Next') + '</div>'
            + '<div class="zv-foot"><div class="zv-tools">' + button('out', 'Zoom out')
            + '<span class="zv-zoom" aria-live="polite"></span>' + button('in', 'Zoom in') + button('rotate', 'Rotate') + '</div>'
            + '<a class="zv-pdf" target="_blank" rel="noopener">Open PDF</a><div class="zv-actions"></div></div></div>';
        document.body.appendChild(dialog);

        ['title', 'note', 'count', 'stage', 'state', 'zoom', 'tools', 'pdf', 'actions'].forEach(function (name) {
            el[name] = dialog.querySelector('.zv-' + name);
        });

        dialog.addEventListener('click', onDialogClick);
        dialog.addEventListener('keydown', onKey);
        dialog.addEventListener('close', onClosed);
        picture = window.ZoonePicture(el.stage, function (zoom, isSmallest, isLargest) {
            el.zoom.textContent = Math.round(zoom * 100) + '%';
            dialog.querySelector('[data-zv="out"]').disabled = isSmallest;
            dialog.querySelector('[data-zv="in"]').disabled = isLargest;
            keepFocus();
        });
    }

    /* --- What to show ------------------------------------------------------- */
    function itemFrom(link, href) {
        return {
            href: href || link.href,
            title: link.dataset.viewer || 'Image',
            note: link.dataset.viewerNote || '',
            pdf: link.dataset.viewerType === 'pdf',
            link: link
        };
    }

    function collect(link) {
        var found = [itemFrom(link)];

        if (link.dataset.viewerItems) {
            found = JSON.parse(link.dataset.viewerItems).map(function (address) {
                return itemFrom(link, new URL(address, document.baseURI).href);
            });
        } else if (link.dataset.viewerGroup) {
            found = Array.from(document.querySelectorAll('a[data-viewer-group]')).filter(function (other) {
                return other.dataset.viewerGroup === link.dataset.viewerGroup;
            }).map(function (other) { return itemFrom(other); });
        }

        // A thumbnail and its View button are one picture; only web addresses are ever loaded.
        return found.filter(function (item, at) {
            return /^https?:/i.test(item.href) && found.findIndex(function (other) { return other.href === item.href; }) === at;
        });
    }

    /** True when the popup took the link over. */
    function open(link) {
        items = collect(link);
        index = items.findIndex(function (item) { return item.href === link.href; });

        if (index < 0 || typeof HTMLDialogElement === 'undefined') { return false; }
        if (!dialog || !dialog.isConnected) { build(); }

        opener = link;
        lockPage(true);
        dialog.showModal();
        show(index);

        return true;
    }

    function show(at) {
        index = (at + items.length) % items.length;
        var item = items[index];
        var mine = ++loadId;
        var many = items.length > 1;

        el.title.textContent = item.title;
        el.note.textContent = item.note;
        el.count.textContent = many ? (index + 1) + ' of ' + items.length : '';
        el.tools.hidden = item.pdf;
        el.pdf.hidden = !item.pdf;
        el.pdf.href = item.href;
        dialog.querySelectorAll('[data-zv="prev"], [data-zv="next"]').forEach(function (b) { b.hidden = !many; });
        drawActions(item);
        picture.clear();
        state('loading', 'Loading…');

        var done = function (ok, message) {
            if (mine !== loadId) { return; }
            state(ok ? '' : 'failed', message || '');
            if (!ok) { el.tools.hidden = true; keepFocus(); }
        };

        if (item.pdf) { showPdf(item, mine, done); } else {
            picture.show(item.href, item.title, function (ok) { done(ok, ok ? '' : 'This image could not be opened.'); });
        }
        keepFocus();
    }

    /** A focused button that is now hidden or off would leave the keyboard outside the popup. */
    function keepFocus() {
        var at = document.activeElement;

        if (!dialog.contains(at) || at.disabled || !at.offsetParent) {
            dialog.querySelector('[data-zv="close"]').focus();
        }
    }

    /** Asks for the headers first: a missing file or an ended sign-in must not show as a page inside the popup. */
    function showPdf(item, mine, done) {
        fetch(item.href, { method: 'HEAD', credentials: 'same-origin' }).then(function (answer) {
            if (mine !== loadId) { return; }
            if (!answer.ok || (answer.headers.get('Content-Type') || '').indexOf('application/pdf') !== 0) {
                el.pdf.hidden = true;
                done(false, 'This PDF could not be opened.');
            } else if (navigator.pdfViewerEnabled === false) {
                done(false, 'This browser cannot show a PDF here. Use “Open PDF” below.');
            } else {
                var frame = document.createElement('iframe');
                frame.title = item.title;
                frame.onload = function () { done(true); };
                frame.src = item.href;
                el.stage.replaceChildren(frame);
            }
        }).catch(function () { done(false, 'This PDF could not be opened.'); });
    }

    function state(kind, message) {
        el.state.className = 'zv-state' + (kind ? ' is-' + kind : '');
        el.state.querySelector('p').textContent = message;
    }

    function drawActions(item) {
        var scope = item.link.closest('[data-viewer-scope]');
        var real = scope ? Array.from(scope.querySelectorAll('[data-viewer-action]')) : [];

        el.actions.replaceChildren.apply(el.actions, real.map(function (source) {
            var copy = document.createElement('button');
            copy.type = 'button';
            copy.className = 'zv-action is-' + source.dataset.viewerAction;
            copy.textContent = source.textContent.trim();
            copy.addEventListener('click', function () { close(); source.click(); });
            return copy;
        }));
    }

    /* --- Buttons, keys, closing --------------------------------------------- */
    var DO = {
        close: function () { close(); },
        prev: function () { if (items.length > 1) { show(index - 1); } },
        next: function () { if (items.length > 1) { show(index + 1); } },
        in: function () { picture.zoomBy(1.5); },
        out: function () { picture.zoomBy(1 / 1.5); },
        rotate: function () { picture.rotate(); }
    };
    var KEYS = { Escape: 'close', ArrowLeft: 'prev', ArrowRight: 'next', '+': 'in', '=': 'in', '-': 'out', r: 'rotate', R: 'rotate' };

    function onDialogClick(event) {
        var pressed = event.target.closest('[data-zv]');

        if (pressed) { DO[pressed.dataset.zv](); }
        else if (event.target === dialog) { close(); }   // the dark area around the panel
    }

    function onKey(event) {
        event.stopPropagation();    // a form popup underneath must not react as well
        if (!KEYS[event.key] || event.ctrlKey || event.metaKey || event.altKey) { return; }
        event.preventDefault();
        DO[KEYS[event.key]]();
    }

    function close() {
        if (dialog && dialog.open) { dialog.close(); onClosed(); }
    }

    function onClosed() {
        if (!opener) { return; }
        var link = opener;
        opener = null;
        loadId++;
        picture.clear();
        lockPage(false);

        // Livewire may have drawn the link again meanwhile: use the one that now stands for it.
        if (!link.isConnected) {
            link = Array.from(document.querySelectorAll('a[data-viewer]')).find(function (other) { return other.href === link.href; });
        }
        if (link) { link.focus({ preventScroll: true }); }
    }

    function lockPage(on) {
        var root = document.documentElement;
        root.style.setProperty('--zv-gap', on ? (window.innerWidth - root.clientWidth) + 'px' : '0px');
        root.classList.toggle('zv-open', on);
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('a[data-viewer]');
        // Ctrl, Shift or middle click is the person's own choice of a new tab.
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) { return; }
        if (open(link)) { event.preventDefault(); }
    });
    window.addEventListener('resize', function () { if (picture) { picture.layout(); } });
    document.addEventListener('livewire:navigating', close);

    window.ZooneViewer = { open: open, close: close };
})();
