/**
 * CRUD kit browser behaviour. Four jobs only:
 *   1. Scroll to and highlight the first invalid field (docs/rules/validation.md).
 *   2. Drive the shared confirm modal, so no destructive row button uses confirm(),
 *      which would block Livewire for the rest of the page.
 *   3. Mark the tables that scroll sideways, so the user can tell.
 *
 * Cuba is jQuery + Bootstrap 5, so this file assumes both are already loaded.
 */
(function () {
    'use strict';

    var HIGHLIGHT_CLASS = 'crud-field-invalid';
    var HIGHLIGHT_MS = 2200;

    // Two components on one page may share a field name (product and variation
    // photos), so the one that reported the error is searched first.
    function focusInvalidField(fieldKey, component) {
        var selector = '[data-crud-field="' + fieldKey + '"]';
        var wrapper = (component && component.querySelector && component.querySelector(selector)) || document.querySelector(selector);

        if (!wrapper) {
            return;
        }

        wrapper.scrollIntoView({ behavior: 'smooth', block: 'center' });
        wrapper.classList.add(HIGHLIGHT_CLASS);

        window.setTimeout(function () {
            wrapper.classList.remove(HIGHLIGHT_CLASS);
        }, HIGHLIGHT_MS);

        // A searchable dropdown is focused on its button and a rich text box on its
        // editor: their own select and textarea are hidden.
        var input = wrapper.querySelector('[data-select-toggle], [data-rich-editor], input, select, textarea');

        if (input) {
            // Delay past the smooth scroll so focus does not fight it.
            window.setTimeout(function () {
                input.focus({ preventScroll: true });
            }, 250);
        }
    }

    document.addEventListener('crud-focus-invalid', function (event) {
        var field = event.detail && event.detail.field;

        if (field) {
            focusInvalidField(field, event.target);
        }
    });

    /**
     * Seller panel, StaysOnItsStore: the screen is not drawn again, so what was
     * typed is still there. The text names stores, so it is never read as HTML.
     */
    document.addEventListener('seller-store-switched', function (event) {
        var note = document.querySelector('[data-store-switched]');

        if (!note) {
            note = document.createElement('div');
            note.className = 'alert alert-danger dark';
            note.setAttribute('role', 'alert');
            note.setAttribute('data-store-switched', '');
            event.target.prepend(note);
        }

        note.textContent = event.detail.message;
        note.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    /** Row and bulk buttons marked data-crud-confirm route through the Bootstrap modal. */
    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-crud-confirm]');

        if (!trigger) {
            return;
        }

        event.preventDefault();

        var modalElement = document.getElementById('crudConfirmModal');

        if (!modalElement) {
            return;
        }

        modalElement.querySelector('[data-crud-confirm-title]').textContent =
            trigger.getAttribute('data-crud-title') || 'Are you sure?';
        modalElement.querySelector('[data-crud-confirm-message]').textContent =
            trigger.getAttribute('data-crud-message') || '';

        var accept = modalElement.querySelector('[data-crud-confirm-accept]');
        accept.textContent = trigger.getAttribute('data-crud-button') || 'Confirm';

        var component = window.Livewire && window.Livewire.find(
            trigger.closest('[wire\\:id]').getAttribute('wire:id')
        );

        var modal = bootstrap.Modal.getOrCreateInstance(modalElement);

        // Replace the handler rather than stacking one per click.
        accept.onclick = function () {
            modal.hide();

            if (!component) {
                return;
            }

            // A row action knows one id; a bulk action acts on the ticked rows
            // and so is called with its key alone.
            var method = trigger.getAttribute('data-crud-method') || 'rowAction';
            var key = trigger.getAttribute('data-crud-action');
            var id = trigger.getAttribute('data-crud-id');

            if (id === null) {
                component.call(method, key);
            } else {
                component.call(method, key, parseInt(id, 10));
            }
        };

        modal.show();
    });

    /** Feather redraws its SVGs on load only, so re-run it after a Livewire swap. */
    document.addEventListener('livewire:navigated', redrawIcons);
    document.addEventListener('livewire:navigated', markWideTables);
    window.addEventListener('resize', markWideTables);
    window.addEventListener('load', markWideTables);
    document.addEventListener('livewire:init', function () {
        window.Livewire.hook('morphed', redrawIcons);
        window.Livewire.hook('morphed', markWideTables);
    });

    /** A table wider than its box says so; the look is in zooneone-crud.css. */
    function markWideTables() {
        document.querySelectorAll('.page-body .table-responsive').forEach(function (box) {
            box.classList.toggle('is-scrolling', box.scrollWidth > box.clientWidth + 1);
        });
    }

    function redrawIcons() {
        if (window.feather) {
            window.feather.replace();
        }
    }
})();
