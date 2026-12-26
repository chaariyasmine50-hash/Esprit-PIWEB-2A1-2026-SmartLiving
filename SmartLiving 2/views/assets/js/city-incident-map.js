(function () {
    'use strict';

    var DEFAULT_CENTER = [36.8065, 10.1815];
    var TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    var ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
    var PRIORITY_COLORS = {
        HIGH: '#DC2626',
        MEDIUM: '#D97706',
        LOW: '#0F766E',
        UNASSIGNED: '#64748B'
    };
    var PRIORITY_LABELS = {
        HIGH: 'High',
        MEDIUM: 'Medium',
        LOW: 'Low'
    };
    var STATUS_LABELS = {
        SUBMITTED: 'Submitted',
        IN_PROGRESS: 'In progress',
        RESOLVED: 'Resolved',
        REJECTED: 'Rejected'
    };

    function translate(key) {
        return window.SmartLivingI18n
            ? window.SmartLivingI18n.translate(key)
            : key;
    }

    function coordinatesAreValid(latitude, longitude) {
        return Number.isFinite(latitude) && Number.isFinite(longitude)
            && latitude >= -90 && latitude <= 90
            && longitude >= -180 && longitude <= 180;
    }

    function internalLink(action, incidentId) {
        var link = new URL('index.php', window.location.href);
        link.searchParams.set('action', action);
        link.searchParams.set('id', String(incidentId));
        return link.toString();
    }

    function appendPopupField(container, labelKey, value) {
        var row = document.createElement('p');
        var label = document.createElement('strong');
        label.textContent = translate(labelKey) + ': ';
        var content = document.createElement('span');
        content.textContent = value || translate('Not provided');
        row.appendChild(label);
        row.appendChild(content);
        container.appendChild(row);
    }

    function createPopup(incident) {
        var popup = document.createElement('div');
        popup.className = 'city-map-popup';

        var title = document.createElement('h3');
        title.textContent = incident.title;
        popup.appendChild(title);

        appendPopupField(popup, 'Category', incident.categoryName || translate('Uncategorized'));
        appendPopupField(
            popup,
            'Priority',
            translate(PRIORITY_LABELS[incident.priority] || 'Unassigned')
        );
        appendPopupField(
            popup,
            'Status',
            translate(STATUS_LABELS[incident.status] || incident.status)
        );
        appendPopupField(popup, 'Location', incident.location || translate('Not provided'));

        var actions = document.createElement('div');
        actions.className = 'city-map-popup-actions';

        var details = document.createElement('a');
        details.href = internalLink('incident_show', incident.id);
        details.className = 'btn btn-primary btn-sm';
        details.textContent = translate('View details');
        actions.appendChild(details);

        var directions = document.createElement('a');
        var destination = incident.latitude.toFixed(7) + ',' + incident.longitude.toFixed(7);
        directions.href = 'https://www.google.com/maps/dir/?api=1&destination='
            + encodeURIComponent(destination);
        directions.target = '_blank';
        directions.rel = 'noopener noreferrer';
        directions.className = 'btn btn-light btn-sm';
        directions.textContent = translate('Get Directions');
        actions.appendChild(directions);
        popup.appendChild(actions);

        return popup;
    }

    function initializeCityMap() {
        var container = document.getElementById('city-incident-map');
        if (!container) {
            return;
        }

        var status = document.getElementById('city-map-status');
        var emptyState = document.getElementById('city-map-empty');
        var mapData;
        try {
            mapData = JSON.parse(container.getAttribute('data-incidents') || '[]');
        } catch (error) {
            console.error('Unable to parse city incident map data.', error);
            status.textContent = translate('The city map could not be loaded. Please refresh the page.');
            status.hidden = false;
            return;
        }

        if (!window.L) {
            status.textContent = translate('The city map could not be loaded. Please refresh the page.');
            status.hidden = false;
            return;
        }

        var incidents = Array.isArray(mapData) ? mapData.filter(function (incident) {
            return incident
                && coordinatesAreValid(Number(incident.latitude), Number(incident.longitude));
        }) : [];

        var map = window.L.map(container, { scrollWheelZoom: false }).setView(DEFAULT_CENTER, 6);
        var tileErrorShown = false;
        window.L.tileLayer(TILE_URL, {
            maxZoom: 19,
            attribution: ATTRIBUTION
        }).on('tileerror', function () {
            if (!tileErrorShown) {
                status.textContent = translate('Map tiles are unavailable right now.');
                status.hidden = false;
                tileErrorShown = true;
            }
        }).addTo(map);

        var markers = [];
        incidents.forEach(function (incident) {
            incident.latitude = Number(incident.latitude);
            incident.longitude = Number(incident.longitude);
            var priorityKey = Object.prototype.hasOwnProperty.call(PRIORITY_COLORS, incident.priority)
                ? incident.priority
                : 'UNASSIGNED';
            var marker = window.L.circleMarker([incident.latitude, incident.longitude], {
                radius: 9,
                color: '#FFFFFF',
                weight: 2,
                fillColor: PRIORITY_COLORS[priorityKey],
                fillOpacity: 0.95
            }).addTo(map);
            marker.bindPopup(createPopup(incident), { maxWidth: 340 });
            markers.push({ marker: marker, incident: incident });
        });

        if (markers.length === 1) {
            map.setView(markers[0].marker.getLatLng(), 14);
        } else if (markers.length > 1) {
            var bounds = window.L.featureGroup(markers.map(function (item) {
                return item.marker;
            })).getBounds();
            map.fitBounds(bounds, { padding: [28, 28], maxZoom: 15 });
        }

        emptyState.hidden = incidents.length > 0;
        document.addEventListener('smartliving:localechange', function () {
            markers.forEach(function (item) {
                var wasOpen = item.marker.isPopupOpen();
                item.marker.setPopupContent(createPopup(item.incident));
                if (wasOpen) {
                    item.marker.openPopup();
                }
            });
            if (tileErrorShown) {
                status.textContent = translate('Map tiles are unavailable right now.');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeCityMap);
    } else {
        initializeCityMap();
    }
})();
