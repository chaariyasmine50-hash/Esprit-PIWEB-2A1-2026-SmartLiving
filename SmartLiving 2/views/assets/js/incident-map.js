(function () {
    'use strict';

    var DEFAULT_CENTER = [36.8065, 10.1815];
    var TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    var ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

    function translate(key, values) {
        return window.SmartLivingI18n
            ? window.SmartLivingI18n.translate(key, values)
            : key;
    }

    function coordinatesAreValid(latitude, longitude) {
        return Number.isFinite(latitude) && Number.isFinite(longitude)
            && latitude >= -90 && latitude <= 90
            && longitude >= -180 && longitude <= 180;
    }

    function coordinatesFromInputs(latitudeInput, longitudeInput) {
        var latitudeText = latitudeInput.value.trim();
        var longitudeText = longitudeInput.value.trim();
        if (latitudeText === '' || longitudeText === '') {
            return null;
        }

        var latitude = Number(latitudeText);
        var longitude = Number(longitudeText);
        return coordinatesAreValid(latitude, longitude)
            ? { latitude: latitude, longitude: longitude }
            : null;
    }

    function initializePicker() {
        var container = document.getElementById('incident-location-map');
        if (!container) {
            return;
        }

        var form = container.closest('form');
        var latitudeInput = form.querySelector('[name="latitude"]');
        var longitudeInput = form.querySelector('[name="longitude"]');
        var locationInput = form.querySelector('[name="location"]');
        var selection = document.getElementById('incident-map-selection');
        var status = document.getElementById('incident-map-status');
        var tileStatus = document.getElementById('incident-map-tile-status');
        var locationButton = document.getElementById('use-current-location');
        var addressRevision = 0;
        var reverseRequestId = 0;
        var reverseDebounce = null;
        var activeController = null;
        var statusKey = null;
        var selectionKey = null;
        var statusValues = {};
        var selectionValues = {};
        var tileStatusKey = null;

        function setStatus(key, values) {
            statusKey = key;
            statusValues = values || {};
            status.textContent = translate(statusKey, statusValues);
        }

        function setSelection(key, values) {
            selectionKey = key;
            selectionValues = values || {};
            selection.textContent = translate(selectionKey, selectionValues);
        }

        function setTileStatus(key) {
            tileStatusKey = key;
            tileStatus.textContent = translate(tileStatusKey);
        }

        if (!window.L) {
            setStatus('The interactive map could not be loaded. You can still enter coordinates below.');
            return;
        }

        var initial = coordinatesFromInputs(latitudeInput, longitudeInput);
        var map = window.L.map(container, { scrollWheelZoom: false })
            .setView(initial ? [initial.latitude, initial.longitude] : DEFAULT_CENTER, initial ? 15 : 6);
        var marker = null;
        var tileErrorShown = false;

        window.L.tileLayer(TILE_URL, {
            maxZoom: 19,
            attribution: ATTRIBUTION
        }).on('tileerror', function () {
            if (!tileErrorShown) {
                setTileStatus('Map tiles are unavailable right now. You can still enter coordinates below.');
                tileErrorShown = true;
            }
        }).addTo(map);

        function writeCoordinates(latitude, longitude) {
            latitudeInput.value = latitude.toFixed(7);
            longitudeInput.value = longitude.toFixed(7);
        }

        function showSelection(latitude, longitude) {
            setSelection('Selected coordinates: :latitude, :longitude', {
                latitude: latitude.toFixed(6),
                longitude: longitude.toFixed(6)
            });
        }

        function cancelReverseLookup() {
            if (reverseDebounce !== null) {
                window.clearTimeout(reverseDebounce);
                reverseDebounce = null;
            }
            if (activeController !== null) {
                activeController.abort();
                activeController = null;
            }
        }

        function requestAddress(latitude, longitude) {
            reverseRequestId += 1;
            cancelReverseLookup();
            var requestId = reverseRequestId;
            var revision = addressRevision;
            var csrfInput = form.querySelector('[name="csrf_token"]');
            locationInput.value = '';
            setStatus('Finding address...');

            reverseDebounce = window.setTimeout(function () {
                reverseDebounce = null;
                var controller = new AbortController();
                activeController = controller;
                fetch('index.php?action=incident_geocode', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
                    },
                    body: new URLSearchParams({
                        csrf_token: csrfInput ? csrfInput.value : '',
                        latitude: latitude.toFixed(7),
                        longitude: longitude.toFixed(7)
                    }),
                    signal: controller.signal
                }).then(function (response) {
                    return response.json().then(function (payload) {
                        return { response: response, payload: payload };
                    });
                }).then(function (result) {
                    if (requestId !== reverseRequestId || revision !== addressRevision) {
                        return;
                    }
                    if (!result.response.ok) {
                        throw new Error('Reverse geocoding request failed.');
                    }
                    if (typeof result.payload.address === 'string' && result.payload.address !== '') {
                        locationInput.value = result.payload.address;
                        setStatus('Address found. You can edit it if needed.');
                    } else {
                        setStatus('No address was found for this point. Please enter it manually.');
                    }
                }).catch(function (error) {
                    if (error.name === 'AbortError'
                        || requestId !== reverseRequestId
                        || revision !== addressRevision) {
                        return;
                    }
                    setStatus('Address lookup failed. You can still enter the address manually.');
                }).finally(function () {
                    if (activeController === controller) {
                        activeController = null;
                    }
                });
            }, 650);
        }

        function placeMarker(latitude, longitude, centerMap, lookupAddress) {
            if (!coordinatesAreValid(latitude, longitude)) {
                return;
            }

            if (!marker) {
                marker = window.L.marker([latitude, longitude], { draggable: true }).addTo(map);
                marker.on('dragend', function (event) {
                    var point = event.target.getLatLng();
                    writeCoordinates(point.lat, point.lng);
                    showSelection(point.lat, point.lng);
                    requestAddress(point.lat, point.lng);
                });
            } else {
                marker.setLatLng([latitude, longitude]);
            }

            writeCoordinates(latitude, longitude);
            showSelection(latitude, longitude);
            if (centerMap) {
                map.setView([latitude, longitude], Math.max(map.getZoom(), 15));
            }
            if (lookupAddress) {
                requestAddress(latitude, longitude);
            }
        }

        map.on('click', function (event) {
            placeMarker(event.latlng.lat, event.latlng.lng, false, true);
        });

        if (initial) {
            placeMarker(initial.latitude, initial.longitude, false, false);
        } else {
            setSelection('Select a point on the map to set the coordinates.');
        }

        function syncMarkerFromInputs() {
            reverseRequestId += 1;
            cancelReverseLookup();
            var coordinates = coordinatesFromInputs(latitudeInput, longitudeInput);
            if (coordinates) {
                placeMarker(coordinates.latitude, coordinates.longitude, false, false);
                return;
            }

            if (marker) {
                map.removeLayer(marker);
                marker = null;
            }

            if (latitudeInput.value.trim() === '' && longitudeInput.value.trim() === '') {
                setSelection('Select a point on the map to set the coordinates.');
            } else {
                setSelection('Enter a valid latitude and longitude, or select a point on the map.');
            }
        }

        latitudeInput.addEventListener('input', syncMarkerFromInputs);
        longitudeInput.addEventListener('input', syncMarkerFromInputs);
        locationInput.addEventListener('input', function () {
            addressRevision += 1;
            reverseRequestId += 1;
            cancelReverseLookup();
        });

        locationButton.addEventListener('click', function () {
            if (!navigator.geolocation) {
                setStatus('This browser does not support device location.');
                return;
            }

            setStatus('Requesting your location. Allow access in your browser if prompted.');
            locationButton.disabled = true;
            navigator.geolocation.getCurrentPosition(function (position) {
                locationButton.disabled = false;
                setStatus('Your current location has been selected.');
                placeMarker(position.coords.latitude, position.coords.longitude, true, true);
            }, function (error) {
                locationButton.disabled = false;
                if (error.code === error.PERMISSION_DENIED) {
                    setStatus('Location permission was denied. You can still choose a point on the map.');
                } else if (error.code === error.POSITION_UNAVAILABLE) {
                    setStatus('Your location is unavailable. You can still choose a point on the map.');
                } else if (error.code === error.TIMEOUT) {
                    setStatus('The location request timed out. Please try again or choose a point on the map.');
                } else {
                    setStatus('Unable to get your location. You can still choose a point on the map.');
                }
            }, {
                enableHighAccuracy: true,
                maximumAge: 60000,
                timeout: 15000
            });
        });

        document.addEventListener('smartliving:localechange', function () {
            if (statusKey !== null) {
                status.textContent = translate(statusKey, statusValues);
            }
            if (selectionKey !== null) {
                selection.textContent = translate(selectionKey, selectionValues);
            }
            if (tileStatusKey !== null) {
                tileStatus.textContent = translate(tileStatusKey);
            }
        });
    }

    function initializeDetailMap() {
        var container = document.getElementById('incident-detail-map');
        if (!container) {
            return;
        }

        var latitude = Number(container.dataset.lat);
        var longitude = Number(container.dataset.lng);
        if (!window.L || !coordinatesAreValid(latitude, longitude)) {
            return;
        }

        var map = window.L.map(container, { scrollWheelZoom: false })
            .setView([latitude, longitude], 15);
        window.L.tileLayer(TILE_URL, {
            maxZoom: 19,
            attribution: ATTRIBUTION
        }).addTo(map);
        window.L.marker([latitude, longitude], { draggable: false }).addTo(map);
    }

    function initializeMaps() {
        initializePicker();
        initializeDetailMap();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeMaps);
    } else {
        initializeMaps();
    }
})();
