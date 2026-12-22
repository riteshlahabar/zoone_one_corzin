/* ============================================================================
   The Google map behind <x-map.google> (resources/views/components/map).
   Shows our own pins only. Google's script is loaded once, on the first map.
   If it cannot load, or Google refuses the key, each map becomes the free
   embed of its first pin.
   ========================================================================== */
(function () {
    'use strict';

    if (window.zoMap) {
        window.zoMap.flush();

        return;
    }

    var INDIA = { lat: 22.5, lng: 79 };
    var WATCHED = ['data-pins', 'data-centre', 'data-embed'];
    var STYLES = [
        { featureType: 'poi', stylers: [{ visibility: 'off' }] },
        { featureType: 'transit', stylers: [{ visibility: 'off' }] },
    ];

    var states = new WeakMap(); // map element => {map, markers, info, marker}
    var shown = [];
    var library = null;
    var refused = false;

    function read(el, name, otherwise) {
        try {
            return JSON.parse(el.getAttribute(name)) || otherwise;
        } catch (e) {
            return otherwise;
        }
    }

    function point(pin) {
        return { lat: Number(pin.lat), lng: Number(pin.lng) };
    }

    /** Google's script, once for the whole visit (wire:navigate keeps the window). */
    function google(key) {
        library = library || new Promise(function (resolve, reject) {
            var script = document.createElement('script');

            window.zoGoogleMapsReady = function () {
                Promise.all([
                    window.google.maps.importLibrary('core'),
                    window.google.maps.importLibrary('maps'),
                    window.google.maps.importLibrary('marker'),
                ]).then(function () { resolve(window.google.maps); }, reject);
            };
            script.async = true;
            script.onerror = reject;
            script.src = 'https://maps.googleapis.com/maps/api/js?v=weekly&loading=async&region=IN&callback=zoGoogleMapsReady&key=' + encodeURIComponent(key);
            document.head.appendChild(script);
        });

        return library;
    }

    /** Google calls this when the key is wrong, restricted elsewhere or unpaid. */
    window.gm_authFailure = function () {
        refused = true;
        shown.filter(function (el) { return el.isConnected; }).forEach(embed);
    };

    function embed(el) {
        var canvas = el.querySelector('[data-zo-map-canvas]');
        var url = el.getAttribute('data-embed') || '';

        if (!canvas || url.indexOf('https://www.google.com/maps?') !== 0) {
            return;
        }

        var frame = canvas.querySelector('iframe[data-zo-embed]');

        if (!frame) {
            frame = document.createElement('iframe');
            frame.setAttribute('data-zo-embed', '');
            frame.title = el.getAttribute('data-label') || 'Map';
            frame.referrerPolicy = 'no-referrer-when-downgrade';
            frame.style.cssText = 'width:100%;height:100%;border:0;display:block';
            canvas.replaceChildren(frame);
        }

        if (frame.src !== url) {
            frame.src = url;
        }
    }

    /** Built from text nodes: a name typed by a person is never read as HTML. */
    function bubble(pin) {
        var box = document.createElement('div');
        var title = document.createElement('strong');

        box.style.cssText = 'font-size:13px;line-height:1.5;color:#1b1d45;max-width:220px';
        title.textContent = pin.title || '';
        box.appendChild(title);

        if (pin.subtitle) {
            var line = document.createElement('div');
            line.textContent = pin.subtitle;
            box.appendChild(line);
        }

        if (pin.url) {
            var url = new URL(pin.url, location.href);

            if (url.origin === location.origin) {
                var link = document.createElement('a');
                link.href = url.href;
                link.textContent = 'View details';
                link.style.cssText = 'color:#5b2ca0;font-weight:700';
                box.appendChild(link);
            }
        }

        return box;
    }

    function drawPins(el, state, maps) {
        var pins = read(el, 'data-pins', []);
        var centre = read(el, 'data-centre', null);

        state.markers.forEach(function (marker) { marker.setMap(null); });
        state.info.close();
        state.markers = pins.map(function (pin) {
            var marker = new maps.Marker({ map: state.map, position: point(pin), title: pin.title || '' });

            marker.addListener('click', function () {
                state.info.setContent(bubble(pin));
                state.info.open({ map: state.map, anchor: marker });
            });

            return marker;
        });

        if (pins.length > 1) {
            var bounds = new maps.LatLngBounds();
            pins.forEach(function (pin) { bounds.extend(point(pin)); });
            state.map.fitBounds(bounds, 40);
        } else {
            state.map.setCenter(pins.length ? point(pins[0]) : (centre || INDIA));
            state.map.setZoom(pins.length ? 15 : (centre ? 13 : 5));
        }
    }

    /** The picker's one marker. Moves the view only when the spot is off screen, or when told to. */
    function putMarker(state, position, maps, goThere) {
        if (state.marker) {
            state.marker.setPosition(position);
        } else {
            state.marker = new maps.Marker({ map: state.map, position: position, draggable: true });
            state.marker.addListener('dragend', function (event) { state.picked(event.latLng); });
        }

        if (goThere || !state.map.getBounds() || !state.map.getBounds().contains(position)) {
            state.map.setCenter(position);
            state.map.setZoom(16);
        }
    }

    function drawPicker(el, state, maps) {
        var pin = read(el, 'data-pins', [])[0];
        var centre = read(el, 'data-centre', null);

        if (pin) {
            putMarker(state, point(pin), maps);
        } else if (!state.marker) {
            state.map.setCenter(centre || INDIA);
            state.map.setZoom(centre ? 14 : 5);
        }
    }

    function draw(el) {
        var state = states.get(el);

        if (refused) {
            embed(el);
        } else if (state && state.map) {
            (state.picker ? drawPicker : drawPins)(el, state, window.google.maps);
        }
    }

    function build(el, state, maps) {
        var canvas = el.querySelector('[data-zo-map-canvas]');

        if (!canvas || refused) {
            embed(el);

            return;
        }

        canvas.replaceChildren(); // a page restored by the back button holds a dead map
        state.map = new maps.Map(canvas, {
            center: INDIA, zoom: 5, maxZoom: 19, styles: STYLES, clickableIcons: false,
            streetViewControl: false, mapTypeControl: false, fullscreenControl: true, gestureHandling: 'cooperative',
        });
        state.info = new maps.InfoWindow();
        state.picked = function (latLng) {
            putMarker(state, latLng, maps);
            el.dispatchEvent(new CustomEvent('zo-map-picked', {
                bubbles: true,
                detail: { lat: latLng.lat().toFixed(7), lng: latLng.lng().toFixed(7) },
            }));
        };

        if (state.picker) {
            state.map.addListener('click', function (event) { state.picked(event.latLng); });
        }

        draw(el);
    }

    function mount(el) {
        if (states.has(el) || !el.getAttribute('data-key')) {
            return;
        }

        var state = { map: null, markers: [], info: null, marker: null, picker: el.hasAttribute('data-picker') };

        states.set(el, state);
        shown = shown.filter(function (other) { return other.isConnected; }).concat(el);
        new MutationObserver(function () { draw(el); }).observe(el, { attributes: true, attributeFilter: WATCHED });

        whenNear(el, function () {
            google(el.getAttribute('data-key')).then(
                function (maps) { build(el, state, maps); },
                function () { embed(el); },
            );
        });
    }

    /**
     * A map of places starts once it is about a screen away, so Google's
     * script (about 250 KB) never slows a page whose map is further down, as
     * on the home page. A picker starts at once: its form is about the map.
     */
    function whenNear(el, start) {
        if (el.hasAttribute('data-picker') || !('IntersectionObserver' in window)) {
            start();

            return;
        }

        var watcher = new IntersectionObserver(function (entries) {
            if (entries.some(function (entry) { return entry.isIntersecting; })) {
                watcher.disconnect();
                start();
            }
        }, { rootMargin: '800px 0px' });

        watcher.observe(el);
    }

    window.zoMap = {
        /** Maps wait in the queue, because this file can load after they appear. */
        flush: function () {
            (window.zoMapQueue || []).splice(0).forEach(mount);
        },

        /** Moves a picker's marker to typed numbers; half-typed ones are ignored. */
        place: function (el, lat, lng, goThere) {
            var state = el && states.get(el);
            var position = { lat: parseFloat(lat), lng: parseFloat(lng) };

            if (state && state.map && !refused && Math.abs(position.lat) <= 90 && Math.abs(position.lng) <= 180) {
                putMarker(state, position, window.google.maps, goThere);
            }
        },

        /** Google's Geocoder, for finding an address in this browser; rejects when the script or the key is refused. */
        geocoder: function (key) {
            return google(key).then(function (maps) {
                return maps.importLibrary('geocoding');
            }).then(function (geocoding) {
                if (refused) {
                    throw new Error('zo-map-refused');
                }

                return new geocoding.Geocoder();
            });
        },
    };

    window.zoMap.flush();
}());
