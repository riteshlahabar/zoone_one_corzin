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

    document.addEventListener('click', function (event) {
        var mega = document.getElementById('mega');

        if (mega && !event.target.closest('.mega-wrap')) {
            mega.classList.remove('open');
        }
    });

    /* Scrolls to and highlights the first invalid field, per
       docs/rules/validation.md. A Livewire component dispatches
       `crud-focus-invalid` with the field name after validation fails. */
    document.addEventListener('crud-focus-invalid', function (event) {
        var name = event.detail && event.detail.field;
        var field = name && document.querySelector('[data-field="' + name + '"]');

        if (!field) {
            return;
        }

        field.scrollIntoView({ behavior: 'smooth', block: 'center' });
        field.classList.add('is-invalid');

        var input = field.querySelector('input, select, textarea');

        if (input) {
            input.focus({ preventScroll: true });
        }
    });
})();
