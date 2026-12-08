(function () {
    'use strict';

    var el = document.getElementById('home-map');
    if (!el || typeof window.L === 'undefined') {
        return;
    }

    var lat = parseFloat(el.getAttribute('data-lat'));
    var lng = parseFloat(el.getAttribute('data-lng'));
    if (!isFinite(lat) || !isFinite(lng)) {
        return;
    }

    var map = L.map(el, {
        center: [lat, lng],
        zoom: 16,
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

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
    }).addTo(map);

    L.marker([lat, lng], {
        icon: L.divIcon({
            className: 'home-map__marker',
            html: '<span class="home-map__pin"></span>',
            iconSize: [16, 16],
            iconAnchor: [8, 8]
        }),
        interactive: false,
        keyboard: false,
        alt: 'Amaranta Gótico'
    }).addTo(map);

    var refresh = function () {
        map.invalidateSize({ animate: false, pan: false });
        map.setView([lat, lng], 16, { animate: false });
    };

    if ('ResizeObserver' in window) {
        new ResizeObserver(refresh).observe(el);
    } else {
        window.addEventListener('resize', refresh);
    }
})();
