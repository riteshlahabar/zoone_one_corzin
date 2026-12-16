/** <zo-filter-list>: hides the names that do not match the search box above them. */
(function () {
    'use strict';

    if (window.customElements.get('zo-filter-list')) {
        return;
    }

    var text = window.ZooSearchText;

    window.customElements.define('zo-filter-list', class extends HTMLElement {
        connectedCallback() {
            if (this.box || !this.querySelector('[data-search-input]')) {
                return;
            }

            this.box = text.searchBox(this, () => this.filter());
            this.box.input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault(); // It would send the form around it.
                } else if (event.key === 'Escape') {
                    this.box.set('');
                    this.filter();
                }
            });
        }

        filter() {
            var names = this.querySelector('[data-filter-items]');
            var match = text.matcher(this.box.input.value);
            var shown = 0;

            Array.from(names.children).forEach((item) => {
                var range = match(item.textContent);

                item.hidden = range === null;
                text.paint(item, item.textContent, range || [0, 0]);
                shown += range === null ? 0 : 1;
            });

            names.hidden = shown === 0;
            text.announce(this, this.box.input.value, shown);
        }
    });
})();
