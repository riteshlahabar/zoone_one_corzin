/* ============================================================================
   The shop's pin on the seller's store profile (seller-store::profile-location).
   Fills form.lat and form.lng from the typed address, from GPS or from the pin
   itself, and the address boxes from GPS; nothing is saved until the form is.
   A pin the seller placed, today or before, is never moved by an address
   without asking.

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
    var LABELS = {
        address_line: 'Address', address_line_2: 'Area / locality', city: 'City / village', district: 'District', state: 'State', pincode: 'Pincode',
    };
    var OTHER_WAY = ' Drag the pin onto your shop, or use “Fetch Current location” when you are there.';
    var CHECK = ' Check the pin, drag it if needed, then press Save profile.';
    var POOR_METRES = 100; // warn above this
    var USELESS_METRES = 500; // too far off to fill the address
    var SAME_METRES = 150; // a pin this near to the address needs no question

    function mount(root, wire) {
        var form = root.closest('form');
        var note = root.querySelector('[data-shop-note]');
        var map = root.querySelector('[data-zo-map]');
        var gps = root.querySelector('[data-shop-gps]');
        var key = root.getAttribute('data-key') || '';
        var states = JSON.parse(root.getAttribute('data-states') || '{}');
        var placedBySeller = root.getAttribute('data-own-pin') === '1';
        var seen = signature();
        var fetched = null; // the address GPS filled, once it did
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

        /** Still in the town GPS gave: a shop number or an area typed after it says nothing new about the pin. */
        function isFetchedTown() {
            return fetched !== null && ['city', 'district', 'state', 'pincode'].every(function (name) {
                return fetched[name] === '' || fetched[name] === field(name);
            });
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

        /* -------------------------------------------------- address to pin */

        function findAddress() {
            var mine = ++search;
            var typed = { pincode: field('pincode'), state: field('state') };
            var line = [field('address_line'), field('address_line_2'), field('city'), field('district'), field('state') + ' ' + field('pincode'), 'India'].join(', ');

            seen = signature();
            say('info', 'Finding your address on the map…');
            window.zoGeocode.ask(key, { address: line, componentRestrictions: { country: 'IN' } }).then(function (results) {
                if (mine === search) {
                    useAddress(window.zoGeocode.choose(results, typed, states));
                }
            }).catch(function (error) {
                if (mine === search) {
                    say('warning', window.zoGeocode.errorText(error) + OTHER_WAY);
                }
            });
        }

        function useAddress(found) {
            if (!found.result) {
                say('warning', found.fault + ' The pin was not moved.' + OTHER_WAY);

                return;
            }

            var spot = found.result.geometry.location;
            var move = function () {
                placedBySeller = false;
                fetched = null;
                put(spot.lat(), spot.lng());
                say('success', (window.zoGeocode.isExact(found.result) ? 'The pin is on your address.' : 'The pin is near your address.') + CHECK);
            };

            if (!placedBySeller) {
                move();
            } else if (window.zoGeocode.metres(spot.lat(), spot.lng(), Number(field('lat')), Number(field('lng'))) <= SAME_METRES) {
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
                if (root.isConnected && key !== '' && isComplete() && signature() !== seen && !isFetchedTown()) {
                    findAddress();
                }
            }, 700);
        }

        /* ------------------------------------------ GPS to pin and address */

        function locate() {
            gps.disabled = true;
            say('info', 'Getting your location…');
            window.zoGeocode.myPosition().then(located, function (reason) {
                say('warning', reason);
            }).then(function () { gps.disabled = false; });
        }

        function located(coords) {
            var metres = Math.round(coords.accuracy);
            var tone = metres > POOR_METRES ? 'warning' : 'success';
            var text = 'The pin is at your current location, exact to about ' + (metres < 1000 ? metres + ' metres.' : (metres / 1000).toFixed(1) + ' km.')
                + (metres > POOR_METRES ? ' That is not very exact: drag the pin onto your shop.' : '');

            clearTimeout(timer); // an address typed just before may not take the pin away again
            search++;
            placedBySeller = true;
            put(coords.latitude, coords.longitude);

            if (key === '') {
                say(tone, text + ' Your address cannot be filled on this website yet: please type it, then press Save profile.');
            } else if (metres > USELESS_METRES) {
                say(tone, text + ' It is not exact enough to fill your address. Try again on a mobile with GPS on, or type the address.');
            } else {
                fetchAddress(coords, tone, text);
            }
        }

        function fetchAddress(coords, tone, text) {
            var mine = search;

            say('info', text + ' Getting your address…');
            // In English, whatever the browser speaks: the state is picked from a list in English.
            window.zoGeocode.ask(key, { location: { lat: coords.latitude, lng: coords.longitude }, language: 'en' }).then(function (results) {
                if (mine === search) {
                    fillAddress(window.zoGeocode.addressAt(results, states, coords), tone, text);
                }
            }).catch(function (error) {
                if (mine === search) {
                    say('warning', text + ' Your address was not filled. ' + window.zoGeocode.errorText(error) + ' You can also type the address.');
                }
            });
        }

        /** The seller pressed for it, so it replaces what is in the boxes. A box Google has nothing for stays. */
        function fillAddress(parts, tone, text) {
            var known = Object.keys(parts).filter(function (name) { return parts[name] !== ''; });

            if (known.length === 0) {
                throw new Error('ZERO_RESULTS');
            }

            known.forEach(function (name) { fill(name, parts[name]); });
            seen = signature(); // not typed, so it is not looked up and the pin stays
            fetched = parts;

            // Still empty, or still what was there before: the seller has to type these.
            var missing = ADDRESS.filter(function (name) { return parts[name] === ''; }).map(function (name) { return LABELS[name]; });

            say(missing.length ? 'warning' : tone, text + ' Your address is filled. Please check it and add your shop number.'
                + (missing.length ? ' Google does not know these here, so please type them: ' + missing.join(', ') + '.' : '') + ' Then press Save profile.');
        }

        /* ---------------------------------------------------------- events */

        gps.addEventListener('click', locate);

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
            findAddress();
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
