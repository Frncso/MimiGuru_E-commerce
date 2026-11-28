/*
 * Shared front-end behavior. Owner: front-end.
 * Pages must still work if this file fails to load: every form submits normally first,
 * JavaScript only makes it nicer.
 */
(function () {
    'use strict';

    // Destructive buttons: <button data-confirm="Delete this product?">  → on-page confirm step
    document.addEventListener('submit', function (event) {
        var form = event.target;
        var message = form.getAttribute('data-confirm') ||
            (event.submitter && event.submitter.getAttribute('data-confirm'));
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });

    /**
     * POST helper for fetch() calls (e.g. live cart qty updates).
     *   postForm('/MimiGuru/actions/cart_update.php', { product_id: 3, qty: 2 }).then(data => ...)
     * Sends the CSRF token and asks the server for JSON.
     */
    window.postForm = function (url, fields) {
        var body = new FormData();
        var token = document.querySelector('meta[name="csrf-token"]');
        body.append('_csrf', token ? token.content : '');
        Object.keys(fields).forEach(function (key) { body.append(key, fields[key]); });
        return fetch(url, {
            method: 'POST',
            body: body,
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (response) { return response.json(); });
    };
})();
