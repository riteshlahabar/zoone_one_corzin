/**
 * <zo-search-select>: a dropdown with a search box (x-panel.search-select).
 *
 * The <select> inside it stays the field. Its options are read when the list
 * opens and whenever Livewire changes them, and a choice is written back to it
 * with the events a person's own click would send, so wire:model, dependent
 * lists and validation work as they do for any other select.
 */
(function () {
    'use strict';

    if (window.customElements.get('zo-search-select')) {
        return;
    }

    var GAP = 6;
    var TALLEST = 380;
    var ENOUGH = 300;
    var SHORTEST = 220;
    var text = window.ZooSearchText;
    var current = null; // The one dropdown that is open.

    class SearchSelect extends HTMLElement {
        connectedCallback() {
            if (!this.select) {
                this.select = this.querySelector(':scope > select');
                this.toggle = this.querySelector('[data-select-toggle]');
                this.panel = this.querySelector('[data-select-panel]');
                this.list = this.querySelector('[data-select-list]');
                this.box = text.searchBox(this, () => this.draw(true));
                this.observer = new MutationObserver(() => this.sync());
                this.listen();
            }

            this.close();
            this.observer.observe(this.select, { attributes: true, childList: true, subtree: true, characterData: true });
            this.sync();
        }

        disconnectedCallback() {
            this.observer.disconnect();
            this.close();
        }

        listen() {
            this.toggle.addEventListener('click', () => (current === this ? this.close() : this.open()));
            this.toggle.addEventListener('keydown', (event) => this.onToggleKey(event));
            this.box.input.addEventListener('keydown', (event) => this.onSearchKey(event));
            this.addEventListener('focusout', (event) => {
                if (event.relatedTarget && !this.contains(event.relatedTarget)) {
                    this.close();
                }
            });
            // The search box keeps the focus while a row is pressed.
            this.list.addEventListener('mousedown', (event) => event.preventDefault());
            this.list.addEventListener('click', (event) => this.choose(event.target.closest('[role="option"]')));
        }

        /** Shows on the button what the select holds now. */
        sync() {
            var chosen = Array.from(this.select.selectedOptions).filter((option) => option.value !== '');
            var names = chosen.map((option) => option.text).join(', ');
            var value = this.toggle.querySelector('[data-select-value]');

            value.textContent = names || this.dataset.empty || 'Select…';
            this.toggle.title = names;
            this.toggle.disabled = this.select.disabled;
            this.toggle.classList.toggle('is-invalid', this.select.classList.contains('is-invalid'));

            if (current === this) {
                this.draw();
            }
        }

        open() {
            if (current === this || this.select.disabled) {
                return;
            }

            current = this;
            this.box.set('');
            this.panel.classList.add('is-open');
            this.toggle.setAttribute('aria-expanded', 'true');

            if (this.panel.showPopover) {
                this.panel.showPopover(); // Above every card, table and modal.
            }

            this.draw(true);
            this.place(true);
            this.showActive();
            this.box.input.focus({ preventScroll: true });
        }

        close(refocus) {
            if (refocus) {
                this.toggle.focus({ preventScroll: true });
            }

            current = current === this ? null : current;
            this.panel.classList.remove('is-open');
            this.toggle.setAttribute('aria-expanded', 'false');

            if (this.panel.hidePopover && this.panel.isConnected) {
                this.panel.hidePopover();
            }
        }

        /** Draws the matching options; afresh starts at the choice, or at the first match. */
        draw(afresh) {
            var query = this.box.input.value.trim();
            var match = text.matcher(query);
            var rows = [];

            Array.from(this.select.options).forEach((option, index) => {
                // "Choose a category" clears the choice; it is not a result.
                var range = option.value === '' && query !== '' ? null : match(option.text);

                if (range) {
                    rows.push(this.row(option, index, range));
                }
            });

            this.list.replaceChildren(...rows);
            this.list.hidden = rows.length === 0;
            text.announce(this, query, rows.length);

            if (afresh) {
                this.list.scrollTop = 0;
                this.active = query === '' ? rows.findIndex((row) => row.getAttribute('aria-selected') === 'true') : 0;
            }

            this.setActive(this.active);
        }

        row(option, index, range) {
            var row = document.createElement('div');
            var name = document.createElement('span');

            row.id = this.list.id + '-' + index;
            row.dataset.index = index;
            row.classList.toggle('is-empty', option.value === '');
            row.setAttribute('role', 'option');
            row.setAttribute('aria-selected', String(option.selected));
            text.paint(name, option.text, range);
            row.append(name);

            return row;
        }

        setActive(position) {
            var rows = Array.from(this.list.children);

            this.active = Math.max(0, Math.min(position, rows.length - 1));
            rows.forEach((row, at) => row.classList.toggle('is-active', at === this.active));
            this.box.input.setAttribute('aria-activedescendant', rows.length > 0 ? rows[this.active].id : '');
        }

        showActive() {
            var row = this.list.children[this.active];

            if (row) {
                row.scrollIntoView({ block: 'nearest' });
            }
        }

        choose(row) {
            if (!row) {
                return;
            }

            var option = this.select.options[Number(row.dataset.index)];
            var changes = this.select.multiple || !option.selected;

            if (this.select.multiple) {
                option.selected = !option.selected;
                this.setActive(Array.from(this.list.children).indexOf(row));
            } else {
                option.selected = true;
                this.close(true);
            }

            if (changes) {
                this.select.dispatchEvent(new Event('input', { bubbles: true }));
                this.select.dispatchEvent(new Event('change', { bubbles: true }));
                this.sync();
            }
        }

        onToggleKey(event) {
            var typed = event.key.length === 1 && event.key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey;

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                this.open();
            } else if (typed) {
                this.open(); // The search box has the focus by the time the letter is written.
            }
        }

        onSearchKey(event) {
            if (event.isComposing) {
                return;
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                this.setActive(this.active + (event.key === 'ArrowDown' ? 1 : -1));
                this.showActive();
            } else if (event.key === 'Enter') {
                event.preventDefault();
                this.choose(this.list.children[this.active]);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation(); // Only the list closes, not a modal it is in.
                this.close(true);
            } else if (event.key === 'Tab') {
                this.close(true); // Tab goes on from the button, to the next field.
            }
        }

        /**
         * Under the button, above it, or over it when a phone's keyboard leaves no room.
         * It keeps the height it opened with, so the search box stays put as rows go.
         */
        place(opening) {
            var view = window.visualViewport;
            var field = this.toggle.getBoundingClientRect();
            var top = view.offsetTop + GAP;
            var bottom = view.offsetTop + view.height - GAP;
            var below = bottom - field.bottom - GAP;
            var above = field.top - top - GAP;
            var up = below < ENOUGH && above > below;
            var room = up ? above : below;
            var cover = room < SHORTEST;
            var width = Math.min(Math.max(field.width, 280), view.width - 2 * GAP);
            var left = Math.min(field.left, view.offsetLeft + view.width - width - GAP);
            var style = this.panel.style;

            style.width = width + 'px';
            style.left = Math.max(GAP, left) + 'px';
            style.maxHeight = Math.min(TALLEST, cover ? bottom - top : room) + 'px';
            this.height = opening ? this.panel.offsetHeight : this.height;
            style.top = (cover ? top : (up ? Math.max(top, field.top - GAP - this.height) : field.bottom + GAP)) + 'px';
        }
    }

    window.customElements.define('zo-search-select', SearchSelect);

    function follow(event) {
        if (current && !(event.target instanceof Node && current.panel.contains(event.target))) {
            current.place();
        }
    }

    window.addEventListener('scroll', follow, { capture: true, passive: true });
    window.addEventListener('resize', follow);
    window.visualViewport.addEventListener('resize', follow);

    document.addEventListener('pointerdown', function (event) {
        if (current && !current.contains(event.target)) {
            current.close();
        }
    });

    /** The label belongs to the hidden select; a click on it goes to the button. */
    document.addEventListener('click', function (event) {
        var label = event.target.closest('label[for]');
        var field = label && document.getElementById(label.htmlFor);
        var owner = field && field.closest('zo-search-select');

        if (owner) {
            owner.toggle.focus();
        }
    });

    /** Livewire sets a select's value without an event, once it has redrawn the page. */
    function syncAll() {
        window.setTimeout(function () {
            document.querySelectorAll('zo-search-select').forEach(function (field) { field.sync(); });
        });
    }

    document.addEventListener('livewire:initialized', syncAll);
    document.addEventListener('livewire:navigated', syncAll);
    document.addEventListener('livewire:init', function () { window.Livewire.hook('morphed', syncAll); });
})();
