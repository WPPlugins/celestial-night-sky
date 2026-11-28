(function () {
    'use strict';
    var button = document.getElementById('cns-current-location');
    var status = document.getElementById('cns-location-status');
    if (!button || !status) { return; }
    button.addEventListener('click', function () {
        if (!window.isSecureContext || !navigator.geolocation) {
            status.textContent = 'Location access requires HTTPS and a browser with location support. Enter coordinates manually.';
            return;
        }
        button.disabled = true;
        status.textContent = 'Finding your location…';
        navigator.geolocation.getCurrentPosition(function (position) {
            var lat = position.coords.latitude;
            var lon = position.coords.longitude;
            if (!Number.isFinite(lat) || !Number.isFinite(lon) || Math.abs(lat) > 90 || Math.abs(lon) > 180) {
                status.textContent = 'Your browser returned an invalid location. Enter coordinates manually.';
                button.disabled = false;
                return;
            }
            document.getElementById('cnst2-latitude').value = lat.toFixed(6);
            document.getElementById('cnst2-longitude').value = lon.toFixed(6);
            var timezone = '';
            try { timezone = Intl.DateTimeFormat().resolvedOptions().timeZone; } catch (error) { /* Keep the saved timezone. */ }
            if (timezone) { document.getElementById('cnst2-timezone').value = timezone; }
            var label = document.getElementById('cnst2-location_name');
            if (!label.value.trim() || label.value === 'Observing location') { label.value = 'Current location'; }
            status.textContent = 'Coordinates filled. Review your location label, device timezone and Bortle class, then save your settings.';
            button.disabled = false;
        }, function (error) {
            var messages = {
                1: 'Location permission was denied or blocked. Allow location access in your browser, or enter coordinates manually.',
                2: 'Your location could not be determined. Try again or enter coordinates manually.',
                3: 'The location request timed out. Try again or enter coordinates manually.'
            };
            status.textContent = messages[error.code] || 'Location is unavailable. Enter coordinates manually.';
            button.disabled = false;
        }, { enableHighAccuracy: false, timeout: 15000, maximumAge: 60000 });
    });
}());
