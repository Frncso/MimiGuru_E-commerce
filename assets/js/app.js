// forms should still work even without this file, js is just extra
(function () {
    'use strict';

    // add data-confirm="Delete this?" to a form or button to ask first
    document.addEventListener('submit', function (event) {
        var form = event.target;
        var message = form.getAttribute('data-confirm') ||
            (event.submitter && event.submitter.getAttribute('data-confirm'));
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });

    // for fetch requests (ex. cart qty), sends the csrf token and gets json back
    // postForm(url, { product_id: 3, qty: 2 }).then(function (data) { ... })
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
