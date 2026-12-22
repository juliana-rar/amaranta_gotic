(function () {
    'use strict';

    var els = document.querySelectorAll('[data-leaflet-map]');
    if (!els.length || typeof window.L === 'undefined') {
        return;
    }

    /* World Street Map (Esri): tonalidad clara/gris con color —calles en
       salmón, parques en verde— y agua en azul. La saturación se modera en
       CSS ([data-leaflet-map] .leaflet-tile-pane) para que el mapa hable el
       mismo idioma que el resto del sitio. */
    var TILES = 'https://services.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}';
    var ATTRIBUTION = '&copy; <a href="https://www.esri.com/" target="_blank" rel="noopener">Esri</a>, HERE, Garmin, FAO, NOAA, USGS, <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

    Array.prototype.forEach.call(els, function (el) {
        var lat = parseFloat(el.getAttribute('data-lat'));
        var lng = parseFloat(el.getAttribute('data-lng'));
        var zoom = parseInt(el.getAttribute('data-zoom') || '16', 10);
        var href = el.getAttribute('data-href');
        if (!isFinite(lat) || !isFinite(lng)) {
            return;
        }

        var map = L.map(el, {
            center: [lat, lng],
            zoom: zoom,
            zoomControl: false,
            attributionControl: true,
            scrollWheelZoom: false,
            dragging: false,
            touchZoom: false,
            doubleClickZoom: false,
            boxZoom: false,
            keyboard: false,
            fadeAnimation: false,
            markerZoomAnimation: false
        });

        map.attributionControl.setPrefix(false);

        L.tileLayer(TILES, {
            maxZoom: 19,
            attribution: ATTRIBUTION
        }).addTo(map);

        L.marker([lat, lng], {
            icon: L.divIcon({
                className: 'map-marker',
                html: '<span class="map-pin"></span>',
                iconSize: [16, 16],
                iconAnchor: [8, 8]
            }),
            interactive: false,
            keyboard: false,
            alt: 'Amaranta Gótico'
        }).addTo(map);

        /* Sin botón: el mapa entero es la puerta de entrada a Google Maps. */
        if (href) {
            map.on('click', function () {
                window.open(href, '_blank', 'noopener');
            });
        }

        var refresh = function () {
            map.invalidateSize({ animate: false, pan: false });
            map.setView([lat, lng], zoom, { animate: false });
        };

        if ('ResizeObserver' in window) {
            new ResizeObserver(refresh).observe(el);
        } else {
            window.addEventListener('resize', refresh);
        }
    });
})();
