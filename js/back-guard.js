/**
 * UriosPay - guest-page Back-button guard
 * ---------------------------------------------------------------------
 * A web page cannot disable the browser's Back button. This script only
 * fixes the common case where Back restores a guest-only form from the
 * browser's back/forward cache after the user has signed in. Reloading
 * sends the request to the server, where require_guest() redirects a
 * signed-in user to the dashboard.
 */
(function () {
    'use strict';

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
})();
