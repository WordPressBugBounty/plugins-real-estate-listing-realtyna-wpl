/**
 * WPL - Google Maps compatibility layer
 *
 * 1) Drawing: Google removed the Drawing library (google.maps.drawing) from the Maps JavaScript API.
 *    When it isn't loaded and wpl_gmaps_drawing is true (APS addon installed, filter wpl_googlemaps_drawing),
 *    this file provides a compatible google.maps.drawing.DrawingManager
 *    (polygon, polyline, circle, rectangle) so existing WPL and add-on code keeps working unchanged:
 *    same options, setOptions/setDrawingMode/setMap, and the overlaycomplete / <type>complete events.
 *
 * 2) Places: helpers for google.maps.places.PlaceAutocompleteElement, which replaces the legacy
 *    SearchBox and Autocomplete widgets (not available to new Google Cloud customers, and they log
 *    deprecation warnings). Needs "Places API (New)" enabled on the API key. Set
 *    wpl_gmaps_legacy_places = true (filter wpl_googlemaps_legacy_places) to keep the legacy widgets.
 */

var wpl_gmaps_drawing = (typeof wpl_gmaps_drawing !== 'undefined') ? wpl_gmaps_drawing : false;
var wpl_gmaps_legacy_places = (typeof wpl_gmaps_legacy_places !== 'undefined') ? wpl_gmaps_legacy_places : false;

/**
 * Google Maps API callback (callback=wpl_googlemaps_loaded): installs the compatibility layer,
 * then runs the WPL map callbacks.
 */
function wpl_googlemaps_loaded()
{
    wpl_gmaps_compat_install();
    if(typeof wpl_do_googlemaps_callbacks === 'function') wpl_do_googlemaps_callbacks();
}

/**
 * Installs the Drawing replacement when it's enabled (wpl_gmaps_drawing) and Google's Drawing library isn't available.
 * Returns true once there is nothing left to do. Safe to call more than once.
 */
function wpl_gmaps_compat_install()
{
    if(!wpl_gmaps_drawing) return true;
    if(typeof google === 'undefined' || !google.maps || !google.maps.MVCObject) return false;
    if(google.maps.drawing && google.maps.drawing.DrawingManager) return true;

    var OverlayType = {
        MARKER: 'marker',
        POLYGON: 'polygon',
        POLYLINE: 'polyline',
        RECTANGLE: 'rectangle',
        CIRCLE: 'circle'
    };

    var ICONS = {
        hand: '<path d="M9 11V5.5a1.5 1.5 0 0 1 3 0V11m0-1V4.5a1.5 1.5 0 0 1 3 0V11m0-.5V6.5a1.5 1.5 0 0 1 3 0V14a6 6 0 0 1-6 6h-1a6 6 0 0 1-5-2.7L3.6 13.6a1.5 1.5 0 0 1 2.5-1.7L9 15V8.5"/>',
        polygon: '<path d="M12 3l8 6-3 10H7L4 9z"/>',
        polyline: '<path d="M3 17l6-6 4 4 8-8"/>',
        circle: '<circle cx="12" cy="12" r="8"/>',
        rectangle: '<rect x="4" y="6" width="16" height="12"/>'
    };

    var TITLES = {
        hand: 'Stop drawing',
        polygon: 'Draw a shape',
        polyline: 'Draw a line',
        circle: 'Draw a circle',
        rectangle: 'Draw a rectangle'
    };

    var SNAP_PX = 12;

    function DrawingManager(options)
    {
        this._listeners = [];
        this._vertices = [];
        this._temp = null;
        this._guide = null;
        this._start = null;
        this._control = null;
        this._controlMap = null;
        this._savedMapOptions = null;

        this.setValues({
            drawingMode: null,
            drawingControl: true,
            drawingControlOptions: {},
            map: null
        });

        if(options) this.setOptions(options);
    }

    DrawingManager.prototype = new google.maps.MVCObject();
    DrawingManager.prototype.constructor = DrawingManager;

    DrawingManager.prototype.setOptions = function(options)
    {
        options = options || {};

        var mode_changed = Object.prototype.hasOwnProperty.call(options, 'drawingMode');
        var map_changed = Object.prototype.hasOwnProperty.call(options, 'map') && options.map !== this.get('map');

        var values = {};
        for(var key in options)
        {
            if(key === 'drawingMode' || key === 'map') continue;
            values[key] = options[key];
        }
        this.setValues(values);

        if(map_changed) this.setMap(options.map);
        else this._renderControl();

        if(mode_changed) this.setDrawingMode(options.drawingMode);
    };

    DrawingManager.prototype.getMap = function()
    {
        return this.get('map') || null;
    };

    DrawingManager.prototype.setMap = function(map)
    {
        this._stopDrawing();
        this._removeControl();
        this.set('map', map || null);
        this._renderControl();

        if(map && this.get('drawingMode')) this._startDrawing();
    };

    DrawingManager.prototype.getDrawingMode = function()
    {
        return this.get('drawingMode') || null;
    };

    DrawingManager.prototype.setDrawingMode = function(mode)
    {
        mode = mode || null;
        if(mode && !this._isSupported(mode)) mode = null;

        this._stopDrawing();
        this.set('drawingMode', mode);
        this._updateControlState();

        if(mode && this.getMap()) this._startDrawing();
    };

    DrawingManager.prototype._isSupported = function(mode)
    {
        return mode === OverlayType.POLYGON || mode === OverlayType.POLYLINE || mode === OverlayType.CIRCLE || mode === OverlayType.RECTANGLE;
    };

    DrawingManager.prototype._modes = function()
    {
        var control_options = this.get('drawingControlOptions') || {};
        var modes = control_options.drawingModes || [OverlayType.MARKER, OverlayType.POLYLINE, OverlayType.RECTANGLE, OverlayType.CIRCLE, OverlayType.POLYGON];
        var self = this;

        return modes.filter(function(mode) { return self._isSupported(mode); });
    };

    /** Control (buttons on the map) **/
    DrawingManager.prototype._renderControl = function()
    {
        var map = this.getMap();
        if(!map || !this.get('drawingControl'))
        {
            this._removeControl();
            return;
        }

        if(this._control) return;

        var self = this;
        var control = document.createElement('div');
        control.className = 'wpl-gmaps-drawing-control';
        control.style.cssText = 'display:flex;margin:10px;background:#fff;border-radius:2px;box-shadow:0 1px 4px -1px rgba(0,0,0,.3);overflow:hidden;';

        var buttons = ['hand'].concat(this._modes());
        buttons.forEach(function(name)
        {
            var button = document.createElement('button');
            button.type = 'button';
            button.title = TITLES[name] || name;
            button.setAttribute('aria-label', button.title);
            button.setAttribute('data-mode', name === 'hand' ? '' : name);
            button.style.cssText = 'width:32px;height:32px;padding:6px;margin:0;border:0;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#565656;';
            button.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[name] || '') + '</svg>';

            button.addEventListener('click', function(e)
            {
                e.preventDefault();
                e.stopPropagation();
                self.setDrawingMode(name === 'hand' ? null : name);
            });

            control.appendChild(button);
        });

        var control_options = this.get('drawingControlOptions') || {};
        var position = (typeof control_options.position !== 'undefined') ? control_options.position : google.maps.ControlPosition.TOP_LEFT;

        map.controls[position].push(control);
        this._control = control;
        this._controlMap = map;
        this._controlPosition = position;
        this._updateControlState();
    };

    DrawingManager.prototype._removeControl = function()
    {
        if(!this._control || !this._controlMap) return;

        var controls = this._controlMap.controls[this._controlPosition];
        var control = this._control;
        controls.forEach(function(element, index)
        {
            if(element === control) controls.removeAt(index);
        });

        this._control = null;
        this._controlMap = null;
    };

    DrawingManager.prototype._updateControlState = function()
    {
        if(!this._control) return;

        var mode = this.getDrawingMode() || '';
        var buttons = this._control.querySelectorAll('button');
        for(var i = 0; i < buttons.length; i++)
        {
            var active = buttons[i].getAttribute('data-mode') === mode;
            buttons[i].style.background = active ? '#e8f0fe' : '#fff';
            buttons[i].style.color = active ? '#1a73e8' : '#565656';
            buttons[i].setAttribute('aria-pressed', active ? 'true' : 'false');
        }
    };

    /** Drawing **/
    DrawingManager.prototype._startDrawing = function()
    {
        var map = this.getMap();
        var self = this;

        this._savedMapOptions = {
            draggableCursor: map.get('draggableCursor'),
            disableDoubleClickZoom: map.get('disableDoubleClickZoom'),
            clickableIcons: map.get('clickableIcons')
        };

        map.setOptions({draggableCursor: 'crosshair', disableDoubleClickZoom: true, clickableIcons: false});

        this._listeners.push(google.maps.event.addListener(map, 'click', function(e) { self._onClick(e); }));
        this._listeners.push(google.maps.event.addListener(map, 'mousemove', function(e) { self._onMove(e); }));

        this._keyHandler = function(e)
        {
            if(e.key === 'Escape' || e.keyCode === 27) self._cancelShape();
        };
        document.addEventListener('keydown', this._keyHandler);
    };

    DrawingManager.prototype._stopDrawing = function()
    {
        this._listeners.forEach(function(listener) { google.maps.event.removeListener(listener); });
        this._listeners = [];

        if(this._keyHandler)
        {
            document.removeEventListener('keydown', this._keyHandler);
            this._keyHandler = null;
        }

        this._cancelShape();

        var map = this.getMap();
        if(map && this._savedMapOptions)
        {
            map.setOptions({
                draggableCursor: this._savedMapOptions.draggableCursor || null,
                disableDoubleClickZoom: !!this._savedMapOptions.disableDoubleClickZoom,
                clickableIcons: (typeof this._savedMapOptions.clickableIcons === 'undefined') ? true : this._savedMapOptions.clickableIcons
            });
        }

        this._savedMapOptions = null;
    };

    DrawingManager.prototype._cancelShape = function()
    {
        if(this._temp) this._temp.setMap(null);
        if(this._guide) this._guide.setMap(null);

        this._temp = null;
        this._guide = null;
        this._vertices = [];
        this._start = null;
    };

    DrawingManager.prototype._shapeOptions = function(type)
    {
        var options = this.get(type + 'Options') || {};
        var copy = {};
        for(var key in options) copy[key] = options[key];
        return copy;
    };

    DrawingManager.prototype._tempOptions = function(type)
    {
        var options = this._shapeOptions(type);
        options.clickable = false;
        options.editable = false;
        options.draggable = false;
        options.map = this.getMap();
        return options;
    };

    DrawingManager.prototype._pixelDistance = function(a, b)
    {
        var map = this.getMap();
        var projection = map.getProjection();
        if(!projection) return Infinity;

        var scale = Math.pow(2, map.getZoom());
        var pa = projection.fromLatLngToPoint(a);
        var pb = projection.fromLatLngToPoint(b);

        return Math.sqrt(Math.pow((pa.x - pb.x) * scale, 2) + Math.pow((pa.y - pb.y) * scale, 2));
    };

    DrawingManager.prototype._onClick = function(e)
    {
        if(!e || !e.latLng) return;

        var mode = this.getDrawingMode();
        if(mode === OverlayType.POLYGON || mode === OverlayType.POLYLINE) this._clickPath(mode, e.latLng);
        else if(mode === OverlayType.CIRCLE || mode === OverlayType.RECTANGLE) this._clickTwoPoint(mode, e.latLng);
    };

    DrawingManager.prototype._clickPath = function(mode, latLng)
    {
        var count = this._vertices.length;
        var min_vertices = (mode === OverlayType.POLYGON) ? 3 : 2;

        // Finish: click on the first point (polygon) or click again on the last point (double click)
        if(count >= min_vertices)
        {
            var near_first = (mode === OverlayType.POLYGON) && this._pixelDistance(latLng, this._vertices[0]) <= SNAP_PX;
            var near_last = this._pixelDistance(latLng, this._vertices[count - 1]) <= SNAP_PX;

            if(near_first || near_last)
            {
                this._completePath(mode);
                return;
            }
        }
        else if(count && this._pixelDistance(latLng, this._vertices[count - 1]) <= SNAP_PX) return;

        this._vertices.push(latLng);

        if(!this._temp) this._temp = new google.maps.Polyline(this._tempOptions(mode === OverlayType.POLYGON ? 'polygon' : 'polyline'));
        this._temp.setPath(this._vertices.slice());
    };

    DrawingManager.prototype._completePath = function(mode)
    {
        var path = this._vertices.slice();
        this._cancelShape();

        var options = this._shapeOptions(mode);
        options.map = this.getMap();

        var overlay;
        if(mode === OverlayType.POLYGON)
        {
            options.paths = path;
            overlay = new google.maps.Polygon(options);
        }
        else
        {
            options.path = path;
            overlay = new google.maps.Polyline(options);
        }

        this._complete(mode, overlay);
    };

    DrawingManager.prototype._clickTwoPoint = function(mode, latLng)
    {
        if(!this._start)
        {
            this._start = latLng;

            if(mode === OverlayType.CIRCLE)
            {
                var circle_options = this._tempOptions('circle');
                circle_options.center = latLng;
                circle_options.radius = 0;
                this._temp = new google.maps.Circle(circle_options);
            }
            else
            {
                var rectangle_options = this._tempOptions('rectangle');
                rectangle_options.bounds = new google.maps.LatLngBounds(latLng, latLng);
                this._temp = new google.maps.Rectangle(rectangle_options);
            }

            return;
        }

        if(this._pixelDistance(latLng, this._start) <= SNAP_PX) return;

        var start = this._start;
        this._cancelShape();

        var options = this._shapeOptions(mode);
        options.map = this.getMap();

        var overlay;
        if(mode === OverlayType.CIRCLE)
        {
            options.center = start;
            options.radius = google.maps.geometry && google.maps.geometry.spherical ? google.maps.geometry.spherical.computeDistanceBetween(start, latLng) : this._distance(start, latLng);
            overlay = new google.maps.Circle(options);
        }
        else
        {
            options.bounds = this._bounds(start, latLng);
            overlay = new google.maps.Rectangle(options);
        }

        this._complete(mode, overlay);
    };

    DrawingManager.prototype._onMove = function(e)
    {
        if(!e || !e.latLng) return;

        var mode = this.getDrawingMode();
        if((mode === OverlayType.POLYGON || mode === OverlayType.POLYLINE) && this._vertices.length)
        {
            var guide_path = [this._vertices[this._vertices.length - 1], e.latLng];
            if(mode === OverlayType.POLYGON && this._vertices.length >= 2) guide_path.push(this._vertices[0]);

            if(!this._guide)
            {
                var guide_options = this._tempOptions(mode === OverlayType.POLYGON ? 'polygon' : 'polyline');
                guide_options.strokeOpacity = 0.5;
                this._guide = new google.maps.Polyline(guide_options);
            }

            this._guide.setPath(guide_path);
        }
        else if(this._start && this._temp)
        {
            if(mode === OverlayType.CIRCLE) this._temp.setRadius(google.maps.geometry && google.maps.geometry.spherical ? google.maps.geometry.spherical.computeDistanceBetween(this._start, e.latLng) : this._distance(this._start, e.latLng));
            else if(mode === OverlayType.RECTANGLE) this._temp.setBounds(this._bounds(this._start, e.latLng));
        }
    };

    DrawingManager.prototype._bounds = function(a, b)
    {
        return new google.maps.LatLngBounds(
            new google.maps.LatLng(Math.min(a.lat(), b.lat()), Math.min(a.lng(), b.lng())),
            new google.maps.LatLng(Math.max(a.lat(), b.lat()), Math.max(a.lng(), b.lng()))
        );
    };

    // Haversine distance in meters (used when the geometry library isn't loaded)
    DrawingManager.prototype._distance = function(a, b)
    {
        var R = 6378137;
        var rad = Math.PI / 180;
        var dLat = (b.lat() - a.lat()) * rad;
        var dLng = (b.lng() - a.lng()) * rad;
        var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a.lat() * rad) * Math.cos(b.lat() * rad) * Math.sin(dLng / 2) * Math.sin(dLng / 2);

        return 2 * R * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
    };

    DrawingManager.prototype._complete = function(type, overlay)
    {
        google.maps.event.trigger(this, type + 'complete', overlay);
        google.maps.event.trigger(this, 'overlaycomplete', {type: type, overlay: overlay});
    };

    google.maps.drawing = {
        OverlayType: OverlayType,
        DrawingManager: DrawingManager,
        _wpl_compat: true
    };

    return true;
}

/**
 * Places API (New) fallback.
 *
 * The new widgets load for every key, but their requests fail when "Places API (New)" isn't enabled on
 * the site's API key, which is common for keys created before it existed. When Google reports that, WPL
 * switches to the legacy widgets and remembers it for the browser session, so later widgets and pages
 * use the legacy ones straight away. Other errors (network, quota) don't switch: a key that only has
 * the new API can't use the legacy one.
 */
var WPL_GMAPS_PLACES_NEW_FAILED_KEY = 'wpl_gmaps_places_new_failed';
var wpl_gmaps_places_new_failed = (function()
{
    try { return window.sessionStorage && window.sessionStorage.getItem(WPL_GMAPS_PLACES_NEW_FAILED_KEY) === '1'; }
    catch(err) { return false; }
})();

/**
 * Whether an error from a Places API (New) request means the API isn't available to this key.
 */
function wpl_gmaps_is_places_new_unavailable(err)
{
    if(!err) return false;

    var text = '';
    try
    {
        var parts = [err.message, err.code, err.status, err.name, (err.error && err.error.message), (err.error && err.error.code)];
        text = parts.filter(function(part) { return typeof part !== 'undefined' && part !== null; }).join(' ');
        if(!text) text = String(err);
    }
    catch(e) { text = ''; }

    return /not\s*(been\s*used|activated|enabled|authorized)|ApiNotActivated|API_NOT_ACTIVATED|SERVICE_DISABLED|disabled|PERMISSION_DENIED|REQUEST_DENIED|ApiTargetBlocked|blocked|\b403\b/i.test(text);
}

/**
 * Records that Places API (New) is not available to this key, for the rest of the browser session.
 */
function wpl_gmaps_mark_places_new_failed(err)
{
    if(!wpl_gmaps_places_new_failed && window.console) console.warn('WPL: "Places API (New)" is not enabled on the Google API key; using the legacy Places widgets', err);

    wpl_gmaps_places_new_failed = true;
    try { if(window.sessionStorage) window.sessionStorage.setItem(WPL_GMAPS_PLACES_NEW_FAILED_KEY, '1'); }
    catch(e) {}
}

/**
 * Whether to use PlaceAutocompleteElement (Places API (New)) instead of the legacy SearchBox / Autocomplete.
 */
function wpl_gmaps_use_place_autocomplete()
{
    return !wpl_gmaps_legacy_places && !wpl_gmaps_places_new_failed && typeof google !== 'undefined' && google.maps && google.maps.places && typeof google.maps.places.PlaceAutocompleteElement === 'function';
}

/**
 * Creates a PlaceAutocompleteElement and calls options.onSelect({formattedAddress, location, viewport, name})
 * when the visitor picks a suggestion.
 *
 * options: id, className, placeholder, value, onSelect(place), onInput(text), onError(text)
 *
 * onError is called once, with the text typed so far, when Places API (New) turns out not to be enabled on
 * the API key; the caller should then replace the element with the legacy widget.
 * @return HTMLElement
 */
function wpl_gmaps_place_autocomplete(options)
{
    options = options || {};

    var element = new google.maps.places.PlaceAutocompleteElement({});
    if(options.id) element.id = options.id;
    if(options.className) element.className = options.className;

    var inner_input = function()
    {
        return (element.shadowRoot && element.shadowRoot.querySelector) ? element.shadowRoot.querySelector('input') : null;
    };

    // Placeholder and current value: use the element's properties where supported, otherwise its inner input
    var apply_text = function()
    {
        var input = inner_input();

        if(options.placeholder)
        {
            try { element.placeholder = options.placeholder; } catch(err) {}
            if(input) input.placeholder = options.placeholder;
        }

        if(options.value)
        {
            try { if('value' in element) element.value = options.value; } catch(err) {}
            if(input && !input.value) input.value = options.value;
        }
    };

    apply_text();
    if(window.requestAnimationFrame) window.requestAnimationFrame(apply_text);

    var current_text = function()
    {
        var input = inner_input();
        if(input) return input.value;
        return (typeof element.value === 'string') ? element.value : '';
    };

    // Places API (New) not enabled on the key: switch to the legacy widget (once)
    var failed = false;
    var fail = function(err)
    {
        if(!wpl_gmaps_is_places_new_unavailable(err))
        {
            if(window.console) console.warn('WPL: Google place suggestions could not be loaded', err);
            return false;
        }

        wpl_gmaps_mark_places_new_failed(err);
        if(failed) return true;
        failed = true;

        if(typeof options.onError === 'function') options.onError(current_text());
        return true;
    };

    var on_error_event = function(event)
    {
        fail(event ? (event.error || event.detail || event) : null);
    };

    // gmp-error in the current API, gmp-requesterror in older versions
    element.addEventListener('gmp-error', on_error_event);
    element.addEventListener('gmp-requesterror', on_error_event);

    var deliver = function(place)
    {
        if(!place) return;

        place.fetchFields({fields: ['formattedAddress', 'displayName', 'location', 'viewport']}).then(function()
        {
            if(typeof options.onSelect === 'function')
            {
                options.onSelect({
                    formattedAddress: place.formattedAddress || '',
                    name: place.displayName || '',
                    location: place.location || null,
                    viewport: place.viewport || null
                });
            }
        }).catch(function(err)
        {
            if(!fail(err) && window.console) console.warn('WPL: Google place details could not be loaded', err);
        });
    };

    // Current API: gmp-select with a place prediction
    element.addEventListener('gmp-select', function(event)
    {
        if(event && event.placePrediction) deliver(event.placePrediction.toPlace());
    });

    // Older API versions: gmp-placeselect with a place
    element.addEventListener('gmp-placeselect', function(event)
    {
        if(event && event.place) deliver(event.place);
    });

    if(typeof options.onInput === 'function')
    {
        element.addEventListener('input', function()
        {
            options.onInput(current_text());
        });
    }

    return element;
}

/**
 * Nearby places around a location. Uses Place.searchNearby (Places API (New)) and falls back to the legacy
 * PlacesService.nearbySearch, also when the new API turns out not to be enabled on the API key.
 * Calls callback(places) with [{name, location, icon, types}].
 */
function wpl_gmaps_nearby_places(map, location, radius, callback)
{
    var places = google.maps.places || {};
    radius = Math.min(50000, Math.max(1, parseFloat(radius) || 1000));

    var legacy = function()
    {
        if(!places.PlacesService) return;

        var service = new places.PlacesService(map);
        service.nearbySearch({location: location, radius: radius}, function(results, status)
        {
            if(status !== places.PlacesServiceStatus.OK || !results) return;

            callback(results.map(function(place)
            {
                return {
                    name: place.name || '',
                    location: place.geometry ? place.geometry.location : null,
                    icon: place.icon || '',
                    iconBackground: '',
                    types: place.types || []
                };
            }));
        });
    };

    if(!wpl_gmaps_legacy_places && !wpl_gmaps_places_new_failed && places.Place && typeof places.Place.searchNearby === 'function')
    {
        places.Place.searchNearby({
            fields: ['displayName', 'location', 'types', 'svgIconMaskURI', 'iconBackgroundColor'],
            locationRestriction: {center: location, radius: radius},
            maxResultCount: 20
        }).then(function(response)
        {
            var results = (response && response.places) ? response.places : [];
            callback(results.map(function(place)
            {
                return {
                    name: place.displayName || '',
                    location: place.location,
                    icon: place.svgIconMaskURI || '',
                    iconBackground: place.iconBackgroundColor || '',
                    types: place.types || []
                };
            }));
        }).catch(function(err)
        {
            if(wpl_gmaps_is_places_new_unavailable(err))
            {
                wpl_gmaps_mark_places_new_failed(err);
                legacy();
            }
            else if(window.console) console.warn('WPL: Google nearby places could not be loaded', err);
        });

        return;
    }

    legacy();
}

// Maps API loaded by another plugin or theme with its own callback: install when available
(function()
{
    var tries = 0;
    var timer = setInterval(function()
    {
        tries++;
        if(wpl_gmaps_compat_install() || tries > 120) clearInterval(timer);
    }, 250);
})();
