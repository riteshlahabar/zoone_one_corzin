/**
 * The share icon of every product, service and food item
 * (customer::engagement.share-button). One listener for the whole page, so it
 * also works on cards that Livewire draws later.
 *
 * A phone or tablet opens its own share menu with the item's name and link. A
 * computer copies the link, even when its browser has a share menu too.
 */
(function () {
    'use strict';

    if (window.zooneoneShare) {
        return; // wire:navigate runs page scripts again
    }
    window.zooneoneShare = true;

    function say(message) {
        if (typeof window.notify === 'function') {
            window.notify(message);
        }
    }

    /** A finger is the main way to point: a phone or a tablet, not a laptop with a touch screen. */
    function hasShareMenu() {
        return typeof navigator.share === 'function'
            && typeof window.matchMedia === 'function'
            && window.matchMedia('(pointer: coarse)').matches;
    }

    /** The older way to copy, for a browser without navigator.clipboard (plain http) or one that refuses it. */
    function copyFromField(url) {
        var focused = document.activeElement;
        var field = document.createElement('textarea');
        var done = false;

        field.value = url;
        field.readOnly = true;
        field.setAttribute('aria-hidden', 'true');
        // 16px, or an iPhone zooms in on it.
        field.style.cssText = 'position:fixed;top:0;left:0;opacity:0;font-size:16px';
        document.body.appendChild(field);
        field.focus({ preventScroll: true });
        field.setSelectionRange(0, url.length);

        try {
            done = document.execCommand('copy');
        } catch (error) {
            done = false;
        }

        field.remove();

        if (focused && typeof focused.focus === 'function') {
            focused.focus({ preventScroll: true });
        }

        return done;
    }

    function copy(url) {
        var ready = navigator.clipboard && navigator.clipboard.writeText
            ? navigator.clipboard.writeText(url).then(function () { return true; }, function () { return copyFromField(url); })
            : Promise.resolve(copyFromField(url));

        ready.then(function (copied) {
            say(copied ? 'Link copied' : 'The link could not be copied. Please try again.');
        });
    }

    function share(name, url) {
        // `text` too: WhatsApp on Android leaves the title out.
        navigator.share({ title: name, text: name, url: url }).catch(function (error) {
            // The person closed the menu, or tapped twice and it is open already.
            if (error && (error.name === 'AbortError' || error.name === 'InvalidStateError')) {
                return;
            }

            copy(url);
        });
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-share-url]') : null;

        if (!button) {
            return;
        }

        var url = button.getAttribute('data-share-url');

        if (hasShareMenu()) {
            share(button.getAttribute('data-share-name'), url);
        } else {
            copy(url);
        }
    });
})();
