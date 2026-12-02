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

    // eye button next to a password field: <button type="button" data-toggle-password>
    document.addEventListener('click', function (event) {
        var eye = event.target.closest('[data-toggle-password]');
        if (eye) {
            var input = eye.parentElement.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            eye.querySelector('i').className = show ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill';
        }

        // - and + around a qty box, stays between min and max
        var step = event.target.closest('[data-qty-stepper] [data-step]');
        if (step) {
            var box = step.parentElement.querySelector('input');
            var next = (parseInt(box.value, 10) || 1) + parseInt(step.getAttribute('data-step'), 10);
            box.value = Math.min(Math.max(next, parseInt(box.min, 10) || 1), parseInt(box.max, 10) || 99);
            if (step.closest('[data-cart-qty]')) saveCartQty(box);
        }

        // profile > Address: "Add Address" opens the pop-up empty, "Edit" fills it from data-address
        var addressBtn = event.target.closest('[data-address-open]');
        var addressModal = document.getElementById('addressModal');
        if (addressBtn && addressModal && window.bootstrap) {
            fillAddress(addressModal, JSON.parse(addressBtn.getAttribute('data-address') || 'null'));
            bootstrap.Modal.getOrCreateInstance(addressModal).show();
        }

        // product card on /products opens the details pop-up instead of a new page
        // (ctrl/middle click still opens /products/{id} since thats the href)
        var card = event.target.closest('[data-product-card]');
        var modal = document.getElementById('productModal');
        if (card && modal && window.bootstrap && !event.ctrlKey && !event.metaKey) {
            event.preventDefault();
            fillProduct(modal, JSON.parse(card.getAttribute('data-product')));
            bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });

    function fillProduct(modal, p) {
        var get = function (name) { return modal.querySelector('[data-fill="' + name + '"]'); };
        get('image').src = p.image;
        get('image').alt = p.name;
        get('category').textContent = p.category;
        get('name').textContent = p.name;
        get('description').textContent = p.description;
        get('price').textContent = p.price;
        get('id').value = p.id;
        get('qty').value = 1;
        get('qty').max = Math.max(1, p.stock);
        var stock = get('stock');
        stock.textContent = p.stock > 0 ? p.stock + ' left' : 'Sold out for now';
        stock.className = 'small mb-3 ' + (p.stock > 0 ? 'text-body-secondary' : 'text-danger fw-semibold');
        modal.querySelectorAll('[data-fill="buy"]').forEach(function (btn) { btn.disabled = p.stock < 1; });
        modal.querySelector('textarea').value = '';
    }

    function fillAddress(modal, a) {
        var form = modal.querySelector('form');
        var title = modal.querySelector('.address-pop-title');
        form.reset();
        ['id', 'label', 'recipient_name', 'phone', 'street', 'barangay', 'city', 'province', 'postal_code'].forEach(function (name) {
            form.elements[name].value = a ? (a[name] || '') : '';
        });
        if (!a) form.elements.label.value = 'Home';
        form.elements.is_default.checked = !!(a && a.is_default);
        title.textContent = title.getAttribute(a ? 'data-edit' : 'data-add');
    }

    // cart page: save the new qty after a short pause, then update the totals from the json
    // ({ok, qty, line_total, total, cart_count} from actions/cart_update.php)
    var cartTimer;
    function saveCartQty(box) {
        clearTimeout(cartTimer);
        cartTimer = setTimeout(function () {
            var form = box.form;
            var line = box.closest('[data-cart-line]');
            postForm(form.action, { product_id: form.product_id.value, qty: box.value }).then(function (data) {
                if (!data.ok) { window.location.reload(); return; }
                box.value = data.qty;
                line.querySelector('[data-line-total]').textContent = data.line_total;
                document.querySelector('[data-cart-total]').textContent = data.total;
                document.querySelector('[data-cart-count]').textContent = data.cart_count;
                var dot = document.querySelector('.count-dot');
                if (dot) dot.textContent = data.cart_count;
            }).catch(function () { window.location.reload(); });
        }, 400);
    }

    // filter dropdowns on /products reload the page right away
    document.addEventListener('change', function (event) {
        var form = event.target.closest('form[data-auto-submit]');
        if (form) form.submit();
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
