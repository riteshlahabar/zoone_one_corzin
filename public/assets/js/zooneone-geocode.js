/* ============================================================================
   Where is it? Reads the answers of Google's Geocoder for an Indian shop
   address, and asks the browser for its own position. No page and no map in
   here: it says what an answer means, and whether it is good enough to put a
   pin on. Used by zooneone-shop-location.js.
   ========================================================================== */
(function () {
    'use strict';

    /** An answer that is only a town, a pincode area or bigger: not a shop. */
    var ROUGH = ['country', 'locality', 'postal_code', 'postal_town', 'colloquial_area', 'natural_feature'];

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

        /** The address around a position: each part from the nearest answer that names it. */
        merge: function (results, states) {
            return (results || []).reduce(function (parts, result) {
                var more = read(result, states);

                Object.keys(more).forEach(function (name) { parts[name] = parts[name] || more[name]; });

                return parts;
            }, { pincode: '', city: '', district: '', state: '' });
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
