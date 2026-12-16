/**
 * Finding typed words in a name and drawing the match, for the dropdowns and
 * lists with a search box. A name is only ever written as text, never as HTML.
 */
(function () {
    'use strict';

    /** A function giving [start, end] of the typed text in a name, or null. */
    function matcher(query) {
        var words = query.trim();

        if (words === '') {
            return function () { return [0, 0]; };
        }

        var pattern = new RegExp(words.replace(/[.*+?^${}()|[\]\\/]/g, '\\$&').replace(/\s+/g, '\\s+'), 'iu');

        return function (text) {
            var found = pattern.exec(text);

            return found ? [found.index, found.index + found[0].length] : null;
        };
    }

    /** Writes the name into an element with the matching part in a <mark>. */
    function paint(element, text, range) {
        if (range[0] === range[1]) {
            element.textContent = text;

            return;
        }

        var mark = document.createElement('mark');
        mark.textContent = text.slice(range[0], range[1]);
        element.replaceChildren(text.slice(0, range[0]), mark, text.slice(range[1]));
    }

    /** The search box of one dropdown or list: calls back on typing and on clearing. */
    function searchBox(root, changed) {
        var input = root.querySelector('[data-search-input]');
        var clear = root.querySelector('[data-search-clear]');

        function set(text) {
            input.value = text;
            clear.hidden = text === '';
        }

        // What is typed here is not a field of the form around it.
        input.addEventListener('change', function (event) { event.stopPropagation(); });
        input.addEventListener('input', function (event) {
            event.stopPropagation();
            clear.hidden = input.value === '';
            changed();
        });
        clear.addEventListener('click', function () {
            set('');
            changed();
            input.focus();
        });

        return { input: input, set: set };
    }

    /** "No category found", and the number of results for a screen reader. */
    function announce(root, query, count) {
        var none = root.querySelector('[data-search-none]');
        var status = count === 0 ? none.textContent : count + (count === 1 ? ' result' : ' results');

        none.hidden = count > 0;
        root.querySelector('[data-search-status]').textContent = query.trim() === '' ? '' : status;
    }

    window.ZooSearchText = { matcher: matcher, paint: paint, searchBox: searchBox, announce: announce };
})();
