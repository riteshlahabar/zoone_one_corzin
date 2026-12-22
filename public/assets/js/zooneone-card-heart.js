/**
 * The wishlist heart on every storefront product card
 * (customer::engagement.card-heart). One listener for the whole page, so no
 * card mounts a component of its own.
 *
 * A tap posts the wanted state to the card's own URL (POST
 * /wishlist/items/{id}, CSRF token from the layout's meta tag) and flips every
 * heart of that item on the page to what the server answers. A guest is sent
 * to sign in; the server remembers the item and the page, and saves it after.
 * The server decides everything: this only shows the answer.
 */
(function () {
    'use strict';

    if (window.zooneoneCardHeart) {
        return; // wire:navigate runs page scripts again
    }
    window.zooneoneCardHeart = true;

    function say(message) {
        if (message && typeof window.notify === 'function') {
            window.notify(message);
        }
    }

    function token() {
        var meta = document.querySelector('meta[name="csrf-token"]');

        return meta ? meta.getAttribute('content') : '';
    }

    /** Every heart of this item on the page, so two cards of one product agree. */
    function show(itemId, saved) {
        document.querySelectorAll('[data-wishlist-heart][data-item="' + itemId + '"]').forEach(function (heart) {
            heart.classList.toggle('is-saved', saved);
            heart.setAttribute('aria-pressed', saved ? 'true' : 'false');
            heart.setAttribute('aria-label', saved ? 'Remove from wishlist' : 'Save to wishlist');
            heart.setAttribute('title', saved ? 'Remove from wishlist' : 'Save to wishlist');
        });
    }

    function answer(heart, status, body) {
        if (status === 401 && body.redirect) {
            window.location.assign(body.redirect);

            return;
        }

        if (status === 419) {
            say('This page has expired. Please refresh it and try again.');
        } else if (status === 429) {
            say('Too many taps. Please wait a moment and try again.');
        } else if (status >= 400 || typeof body.saved !== 'boolean') {
            say(body.message || 'Your wishlist could not be changed. Please try again.');
        } else {
            show(heart.getAttribute('data-item'), body.saved);
            say(body.message);
        }
    }

    // Capture, so the tap never reaches the card's link or a Livewire handler.
    document.addEventListener('click', function (event) {
        var heart = event.target.closest ? event.target.closest('[data-wishlist-heart]') : null;

        if (!heart) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        if (heart.getAttribute('aria-busy') === 'true') {
            return;
        }

        heart.setAttribute('aria-busy', 'true');

        fetch(heart.getAttribute('data-wishlist-heart'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ save: heart.getAttribute('aria-pressed') !== 'true' }),
        })
            .then(function (response) {
                return response.json()
                    .catch(function () { return {}; })
                    .then(function (body) { answer(heart, response.status, body); });
            })
            .catch(function () {
                say('Could not reach the server. Please check your connection and try again.');
            })
            .finally(function () {
                heart.removeAttribute('aria-busy');
            });
    }, true);
})();
