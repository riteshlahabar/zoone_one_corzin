/* ============================================================================
   ZOONE ONE storefront — shell chrome behaviour.
   ----------------------------------------------------------------------------
   Only the header, the mega menu and the shared toast live here. Page
   behaviour belongs in that page's own @push('scripts') block.

   Owned by the shell. A page agent must NOT edit this file.
   ========================================================================== */
(function () {
    'use strict';

    var toastTimer = null;

    /** The one toast every customer screen uses. */
    window.notify = function (message) {
        var el = document.getElementById('toast');

        if (!el) {
            return;
        }

        el.textContent = message;
        el.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            el.classList.remove('show');
        }, 2800);
    };

    window.toggleMobileNav = function () {
        var line = document.getElementById('navline');

        if (line) {
            line.classList.toggle('open');
        }
    };

    window.toggleMega = function (event) {
        if (event) {
            event.preventDefault();
        }

        var mega = document.getElementById('mega');

        if (mega) {
            mega.classList.toggle('open');
        }
    };

    /* Tap support for the account dropdown; hover/focus open it on desktop. */
    window.toggleAccountMenu = function (event) {
        if (event) {
            event.preventDefault();
        }

        var menu = document.getElementById('acctmenu');

        if (menu) {
            menu.classList.toggle('open');
        }
    };

    document.addEventListener('click', function (event) {
        var mega = document.getElementById('mega');
        var acct = document.getElementById('acctmenu');

        if (mega && !event.target.closest('.mega-wrap')) {
            mega.classList.remove('open');
        }

        if (acct && !event.target.closest('.acctwrap')) {
            acct.classList.remove('open');
        }

        closeLocationPanel(event.target.closest('.locwrap'));
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeLocationPanel(null);
        }
    });

    /* The location panel's open state lives on the server, because the chosen
       pincode does — so it is closed by telling the component, not by removing
       a class. Hiding it here would leave Livewire thinking it was still open
       and the next toggle would appear to do nothing. */
    function closeLocationPanel(inside) {
        var panel = document.querySelector('.locpanel.open');

        if (!panel || inside || typeof window.Livewire === 'undefined') {
            return;
        }

        window.Livewire.dispatch('close-location-panel');
    }

    /* Back and Forward can bring a page back as it was left, with an old
       number on the cart icon. The header's CartLink is asked to count again;
       a guest's page has no CartLink, so nothing is sent. Bound once:
       wire:navigate runs this file again. */
    if (!window.zoCartRecount) {
        window.zoCartRecount = function () {
            if (typeof window.Livewire !== 'undefined') {
                window.Livewire.dispatch('cart-changed');
            }
        };

        var broughtBack = false;

        document.addEventListener('livewire:navigate', function (event) {
            broughtBack = event.detail.cached === true;
        });

        document.addEventListener('livewire:navigated', function () {
            if (broughtBack) {
                broughtBack = false;
                window.zoCartRecount();
            }
        });

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.zoCartRecount();
            }
        });
    }

    /* Scrolls to and highlights the first invalid field, per
       docs/rules/validation.md. A Livewire component dispatches
       `crud-focus-invalid` with the field name after validation fails. */
    document.addEventListener('crud-focus-invalid', function (event) {
        var name = event.detail && event.detail.field;
        var field = name && document.querySelector('[data-field="' + name + '"]');

        if (!field) {
            return;
        }

        // One as tall as the screen (the tables to choose from) is shown from its top, where its message is.
        var tall = field.offsetHeight > window.innerHeight - 200;

        field.scrollIntoView({ behavior: 'smooth', block: tall ? 'start' : 'center' });
        field.classList.add('is-invalid');

        var input = field.querySelector('input, select, textarea');

        if (input) {
            input.focus({ preventScroll: true });
        }
    });

    /* "Use my current location": asks the browser for a GPS fix and hands the
       point to the header's LocationPicker, which matches it to the nearest
       pincode and keeps the point for this visit, to measure the distances of
       Nearby Places. The browser asks permission and only allows it over HTTPS. */
    window.zoUseMyLocation = function (button) {
        if (!navigator.geolocation) {
            window.notify('Your browser cannot share your location. Enter your pincode instead.');
            return;
        }

        if (button) {
            button.disabled = true;
        }

        navigator.geolocation.getCurrentPosition(function (position) {
            window.Livewire.dispatch('use-coordinates', {
                lat: position.coords.latitude,
                lng: position.coords.longitude,
                accuracy: position.coords.accuracy
            });
        }, function () {
            if (button) {
                button.disabled = false;
            }
            window.notify('Location permission was not given. Enter your pincode instead.');
        }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
    };
})();
