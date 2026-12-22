/* ============================================================================
   The shop's pin on the seller's store profile (seller-store::profile-location).
   Fills form.lat and form.lng from the typed address, from GPS or from the pin
   itself; nothing is saved until the form is. A pin the seller placed, today or
   before, is never moved by an address without asking.

   Every text goes into the page with textContent: an address or a place name
   is never read as HTML.
   ========================================================================== */
(function () {
    'use strict';

    if (window.zoShopLocation) {
        window.zoShopLocation.flush();

        return;
    }

    /** What the pin is found from; the landmark is a hint for people, not for a map. */
    var ADDRESS = ['address_line', 'address_line_2', 'city', 'district', 'state', 'pincode'];
    var LABELS = { pincode: 'Pincode', city: 'City / village', district: 'District', state: 'State' };
    var OTHER_WAY = ' Drag the pin onto your shop, or use “Use my current location” when you are there.';
    var CHECK = ' Check the pin, drag it if needed, then press Save profile.';
    var POOR_METRES = 100; // warn above this
    var USELESS_METRES = 500; // too far off to say anything about the address
    var SAME_METRES = 150; // a pin this near to the address needs no question

    function mount(root, wire) {
        var form = root.closest('form');
        var note = root.querySelector('[data-shop-note]');
        var map = root.querySelector('[data-zo-map]');
        var gps = root.querySelector('[data-shop-gps]');
        var find = root.querySelector('[data-shop-find]');
        var key = root.getAttribute('data-key') || '';
        var states = JSON.parse(root.getAttribute('data-states') || '{}');
        var placedBySeller = root.getAttribute('data-own-pin') === '1';
        var seen = signature();
        var search = 0; // a later search, or a pin moved meanwhile, makes an answer stale
        var timer = null;

        function field(name) {
            return String(wire.form[name] == null ? '' : wire.form[name]).trim();
        }

        function signature() {
            return ADDRESS.map(function (name) { return window.zoGeocode.key(field(name)); }).join('|');
        }

        function isComplete() {
            return ADDRESS.every(function (name) { return field(name) !== ''; }) && /^[1-9]\d{5}$/.test(field('pincode'));
        }

        /** @param {Array<{label: string, run: function()}>} [choices] buttons under the text */
        function say(tone, text, choices) {
            note.className = 'alert mb-2 alert-light-' + tone;
            note.replaceChildren(document.createTextNode(text));

            if (!choices) {
                return;
            }

            var row = document.createElement('div');
            row.className = 'd-flex flex-wrap gap-2 mt-2';
            choices.forEach(function (choice, index) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm ' + (index === 0 ? 'btn-primary' : 'btn-light');
                button.textContent = choice.label;
                button.addEventListener('click', choice.run);
                row.appendChild(button);
            });
            note.appendChild(row);
        }

        function fill(name, value) {
            wire.set('form.' + name, value, false);
        }

        /** Moves the drawn pin. A map still loading, or replaced by the free embed, reads the attributes. */
        function show(lat, lng) {
            var point = Number(lat).toFixed(6) + ',' + Number(lng).toFixed(6);
            var embed = 'https://www.google.com/maps?q=' + point + '&z=16&output=embed';

            map.setAttribute('data-embed', embed);
            map.setAttribute('data-pins', JSON.stringify([{ lat: Number(lat), lng: Number(lng) }]));

            if (key === '') {
                map.querySelector('iframe').src = embed;
            } else if (window.zoMap) {
                window.zoMap.place(map, lat, lng, true);
            }
        }

        function put(lat, lng) {
            fill('lat', Number(lat).toFixed(7));
            fill('lng', Number(lng).toFixed(7));
            show(lat, lng);
        }

        function metresFromPin(lat, lng) {
            var y = (lat - Number(field('lat'))) * 111320;
            var x = (lng - Number(field('lng'))) * 111320 * Math.cos(lat * Math.PI / 180);

            return Math.sqrt(x * x + y * y);
        }

        /* -------------------------------------------------- address to pin */

        function findAddress(asked) {
            var mine = ++search;
            var typed = { pincode: field('pincode'), state: field('state') };
            var line = [field('address_line'), field('address_line_2'), field('city'), field('district'), field('state') + ' ' + field('pincode'), 'India'].join(', ');

            seen = signature();
            say('info', 'Finding your address on the map…');
            window.zoGeocode.ask(key, { address: line, componentRestrictions: { country: 'IN' } }).then(function (results) {
                if (mine === search) {
                    useAddress(window.zoGeocode.choose(results, typed, states), asked);
                }
            }).catch(function (error) {
                if (mine === search) {
                    say('warning', window.zoGeocode.errorText(error) + OTHER_WAY);
                }
            });
        }

        function useAddress(found, asked) {
            if (!found.result) {
                say('warning', found.fault + ' The pin was not moved.' + OTHER_WAY);

                return;
            }

            var spot = found.result.geometry.location;
            var move = function () {
                placedBySeller = false;
                put(spot.lat(), spot.lng());
                say('success', (window.zoGeocode.isExact(found.result) ? 'The pin is on your address.' : 'The pin is near your address.') + CHECK);
            };

            if (!placedBySeller || asked) {
                move();
            } else if (metresFromPin(spot.lat(), spot.lng()) <= SAME_METRES) {
                say('success', 'Your pin already fits this address.');
            } else {
                say('info', 'Your address changed. Move the pin to the new address?', [
                    { label: 'Move the pin', run: move },
                    { label: 'Keep my pin', run: function () { say('info', 'Your pin stays where you put it.'); } },
                ]);
            }
        }

        function addressChanged() {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (root.isConnected && key !== '' && isComplete() && signature() !== seen) {
                    findAddress(false);
                }
            }, 700);
        }

        /* ------------------------------------------------------ GPS to pin */

        function locate() {
            gps.disabled = true;
            say('info', 'Getting your location…');
            window.zoGeocode.myPosition().then(located, function (reason) {
                say('warning', reason);
            }).then(function () { gps.disabled = false; });
        }

        function located(coords) {
            var metres = Math.round(coords.accuracy);
            var text = 'The pin is at your current location, exact to about ' + (metres < 1000 ? metres + ' metres.' : (metres / 1000).toFixed(1) + ' km.')
                + (metres > POOR_METRES ? ' That is not very exact: drag the pin onto your shop.' : CHECK);
            var tone = metres > POOR_METRES ? 'warning' : 'success';
            var mine = ++search;

            placedBySeller = true;
            put(coords.latitude, coords.longitude);
            say(tone, text);

            if (key === '' || metres > USELESS_METRES) {
                return;
            }

            window.zoGeocode.ask(key, { location: { lat: coords.latitude, lng: coords.longitude } }).then(function (results) {
                if (mine === search) {
                    suggest(window.zoGeocode.merge(results, states), tone, text);
                }
            }).catch(function () { /* The pin is placed; only the suggestion is missing. */ });
        }

        /** Empty boxes are filled; a box with something in it is changed only when the seller says so. */
        function suggest(parts, tone, text) {
            var differ = Object.keys(parts).filter(function (name) {
                if (parts[name] !== '' && field(name) === '') {
                    fill(name, parts[name]);
                }

                return parts[name] !== '' && window.zoGeocode.key(parts[name]) !== window.zoGeocode.key(field(name));
            });

            seen = signature();

            if (differ.length === 0) {
                return;
            }

            say(tone, text + ' Google says this place is in: ' + differ.map(function (name) {
                return LABELS[name] + ' ' + parts[name];
            }).join(', ') + '. Change your address to this?', [
                { label: 'Change my address', run: function () {
                    differ.forEach(function (name) { fill(name, parts[name]); });
                    seen = signature();
                    say(tone, 'Your address was changed. ' + text);
                } },
                { label: 'Keep what I typed', run: function () { say(tone, text); } },
            ]);
        }

        /* ---------------------------------------------------------- events */

        gps.addEventListener('click', locate);

        if (find) {
            find.addEventListener('click', function () {
                if (isComplete()) {
                    findAddress(true);
                } else {
                    say('warning', 'Fill in the full shop address with a 6-digit pincode first.');
                }
            });
        }

        root.addEventListener('zo-map-picked', function (event) {
            search++;
            placedBySeller = true;
            fill('lat', event.detail.lat);
            fill('lng', event.detail.lng);
            say('success', 'Pin moved. Press Save profile to keep it.');
        });

        form.addEventListener('change', function (event) {
            var name = event.target.id.replace(/^field-/, '');

            if (name === 'lat' || name === 'lng') {
                search++;
                placedBySeller = true;

                if (field('lat') !== '' && field('lng') !== '' && Math.abs(field('lat')) <= 90 && Math.abs(field('lng')) <= 180) {
                    show(field('lat'), field('lng'));
                }
            } else if (ADDRESS.indexOf(name) !== -1) {
                addressChanged();
            }
        });

        // The last digit of a pincode completes the address without leaving the box.
        form.addEventListener('input', function (event) {
            if (event.target.id === 'field-pincode' && /^[1-9]\d{5}$/.test(event.target.value.trim())) {
                addressChanged();
            }
        });

        // A pin that is only the middle of the pincode, or none: look the address up at once.
        if (key !== '' && !placedBySeller && isComplete()) {
            findAddress(false);
        }
    }

    // Before the form kit scrolls to a wrong number: it cannot scroll into a closed box.
    window.addEventListener('crud-focus-invalid', function (event) {
        var box = document.querySelector('[data-shop-numbers]');

        if (box && /^form\.(lat|lng)$/.test((event.detail && event.detail.field) || '')) {
            box.open = true;
        }
    }, true);

    window.zoShopLocation = {
        /** Forms wait in the queue, because this file or zooneone-geocode.js can load after they appear. */
        flush: function () {
            if (!window.zoGeocode) {
                return;
            }

            (window.zoShopLocationQueue || []).splice(0).forEach(function (waiting) { mount(waiting[0], waiting[1]); });
        },
    };

    window.zoShopLocation.flush();
}());
