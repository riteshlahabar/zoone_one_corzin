/* ============================================================================
   Where is it? Reads the answers of Google's Geocoder for an Indian shop
   address, and asks the browser for its own position. No page and no map in
   here: it says what an answer means, and whether it is good enough to put a
   pin on, or to write in the address boxes. Used by zooneone-shop-location.js.
   ========================================================================== */
(function () {
    'use strict';

    /** An answer that is only a town, a pincode area or bigger: not a shop. */
    var ROUGH = ['country', 'locality', 'postal_code', 'postal_town', 'colloquial_area', 'natural_feature'];

    /** The parts of an answer for the Address box and for Area / locality, smallest first. */
    var STREET = ['premise', 'street_number', 'route'];
    var AREA = ['neighborhood', 'sublocality_level_3', 'sublocality_level_2', 'sublocality_level_1', 'sublocality'];

    /** What the server takes at most (EditsStoreAddress). */
    var LONGEST = { address_line: 255, address_line_2: 255, city: 80, district: 120 };

    /** Names that are no address: a Plus Code, like GV6X+2Q, and "Unnamed Road". */
    var NO_NAME = /[2-9CFGHJMPQRVWX]{4,8}\+[2-9CFGHJMPQRVWX]{2,}|^unnamed road/i;

    var NEAR_METRES = 100; // a building further away than this is not the shop's

    /** By the error code of the browser's geolocation. */
    var NO_POSITION = {
        1: 'You did not allow your location. Allow it for this website in your browser settings, then try again.',
        2: 'Your location is not available right now. Switch on location (GPS) and try again.',
        3: 'Finding your location took too long. Go near a window or outside and try again.',
    };

    /** Lower case, one space, "and" for "&": as App\Support\IndianStates compares names. */
    function key(name) {
        return String(name || '').replace(/&/g, 'and').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function component(result, type) {
        var found = (result.address_components || []).filter(function (part) {
            return part.types.indexOf(type) !== -1;
        })[0];

        return found ? found.long_name : '';
    }

    /** level_3 is the district and level_2 the division, or level_2 the district where there is no level_3. */
    function district(result) {
        var name = component(result, 'administrative_area_level_3') || component(result, 'administrative_area_level_2');

        return / division$/i.test(name) ? '' : name.replace(/ district$/i, '');
    }

    /** The parts of an address the form asks for, as far as Google gives them. */
    function read(result, states) {
        return {
            pincode: component(result, 'postal_code').replace(/\D/g, ''),
            city: component(result, 'locality') || component(result, 'postal_town'),
            district: district(result),
            state: states[key(component(result, 'administrative_area_level_1'))] || '',
        };
    }

    function isRough(result) {
        return (result.types || []).some(function (type) {
            return ROUGH.indexOf(type) !== -1 || type.indexOf('administrative_area') === 0;
        });
    }

    /** Near enough for a small distance, without a map library. */
    function metres(lat, lng, otherLat, otherLng) {
        var y = (lat - otherLat) * 111320;
        var x = (lng - otherLng) * 111320 * Math.cos(lat * Math.PI / 180);

        return Math.sqrt(x * x + y * y);
    }

    /** A road or an area is measured from its middle, so only one place can be too far from a position. */
    function isNear(result, coords) {
        var spot = result.geometry.location;

        return isRough(result) || result.types.indexOf('route') !== -1 || result.types.indexOf('political') !== -1
            || metres(spot.lat(), spot.lng(), coords.latitude, coords.longitude) <= NEAR_METRES;
    }

    /** The named parts of one answer in one line, each once, without the names that have a box of their own. */
    function line(result, types, elsewhere) {
        var used = elsewhere.map(key);

        return types.map(function (type) { return component(result, type).trim(); }).filter(function (name) {
            var isNew = name !== '' && !NO_NAME.test(name) && used.indexOf(key(name)) === -1;

            used.push(key(name));

            return isNew;
        }).join(', ');
    }

    /** Why an answer may not be used, or '' when it may. */
    function fault(result, typed, states) {
        var parts = read(result, states);

        if (isRough(result)) {
            return 'Google found only the area, not your shop\'s address.';
        }

        if (parts.pincode && parts.pincode !== typed.pincode) {
            return 'Google found a place in pincode ' + parts.pincode + ', not in ' + typed.pincode + '.';
        }

        if (parts.state && parts.state !== typed.state) {
            return 'Google found a place in ' + parts.state + ', not in ' + typed.state + '.';
        }

        return parts.pincode || parts.state ? '' : 'Google could not say in which pincode the place it found is.';
    }

    /** zooneone-map.js can load after this file; it is given ten seconds. */
    function mapScript() {
        return new Promise(function (resolve, reject) {
            var tries = 0;

            (function look() {
                if (window.zoMap) {
                    resolve(window.zoMap);
                } else if (++tries > 100) {
                    reject(new Error('no map'));
                } else {
                    setTimeout(look, 100);
                }
            }());
        });
    }

    window.zoGeocode = {
        key: key,
        metres: metres,

        /** One question to Google's Geocoder, with the site's map key: its list of answers. */
        ask: function (mapKey, request) {
            return mapScript().then(function (zoMap) {
                return zoMap.geocoder(mapKey);
            }).then(function (geocoder) {
                return geocoder.geocode(request);
            }).then(function (answer) { return answer.results || []; });
        },

        /**
         * The first answer that is a real place inside the typed pincode and state.
         * @returns {{result: ?object, fault: string}} the fault is the best answer's
         */
        choose: function (results, typed, states) {
            var faults = (results || []).map(function (result) { return fault(result, typed, states); });
            var good = faults.indexOf('');

            return { result: good === -1 ? null : results[good], fault: faults[0] || 'Google did not find this address.' };
        },

        /**
         * The address at a position (its coords), by the names of the form's boxes; '' where Google names
         * nothing. Each box comes whole from the nearest answer that has something for it, so a building
         * never gets the street of another answer.
         */
        addressAt: function (results, states, coords) {
            var near = (results || []).filter(function (result) { return isNear(result, coords); });
            var nearest = function (text) {
                return near.reduce(function (found, result) { return found || text(result); }, '');
            };
            var parts = { address_line_2: nearest(function (result) { return line(result, AREA, []); }) };

            ['city', 'district', 'state', 'pincode'].forEach(function (name) {
                parts[name] = nearest(function (result) { return read(result, states)[name]; });
            });
            parts.address_line = nearest(function (result) {
                return line(result, STREET, parts.address_line_2.split(', ').concat(parts.city, parts.district));
            });
            Object.keys(LONGEST).forEach(function (name) { parts[name] = parts[name].slice(0, LONGEST[name]).trim(); });

            return parts;
        },

        isExact: function (result) {
            return result.geometry.location_type === 'ROOFTOP' && !result.partial_match;
        },

        /** The browser's position (its coords), or a rejection with the text to show. Call it on a press only. */
        myPosition: function () {
            return new Promise(function (resolve, reject) {
                if (window.isSecureContext === false) {
                    reject('Your browser gives the location only on a secure (https) page. Open this page with https:// and try again.');
                } else if (!navigator.geolocation) {
                    reject('This browser cannot give your location. Drag the pin or type the two numbers.');
                } else {
                    navigator.geolocation.getCurrentPosition(function (position) {
                        resolve(position.coords);
                    }, function (error) {
                        reject(NO_POSITION[error.code] || 'Your location could not be found. Please try again.');
                    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
                }
            });
        },

        /** What a refused request means to the seller. */
        errorText: function (error) {
            var text = String((error && (error.code || error.message)) || '');

            if (/ZERO_RESULTS/.test(text)) {
                return 'Google did not find this address.';
            }

            if (/REQUEST_DENIED|zo-map-refused/.test(text)) {
                return 'Finding an address is not switched on for this website yet. Please tell ZooneOne support.';
            }

            if (/OVER_QUERY_LIMIT|OVER_DAILY_LIMIT/.test(text)) {
                return 'Too many address searches just now. Please try again in a minute.';
            }

            return 'Google Maps could not be reached. Check your internet connection and try again.';
        },
    };

    if (window.zoShopLocation) {
        window.zoShopLocation.flush();
    }
}());
