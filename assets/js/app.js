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
            if (step.closest('[data-buynow-qty]')) buyNowTotals(box);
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

        // admin orders: click a row (or its caret) to open the details under it
        var orderRow = event.target.closest('[data-order-toggle]');
        if (orderRow && !event.target.closest('form, button:not(.order-caret)') && !event.ctrlKey && !event.metaKey) {
            event.preventDefault();
            var detail = document.getElementById('order-detail-' + orderRow.getAttribute('data-order-toggle'));
            var open = detail.classList.toggle('d-none') === false;
            orderRow.classList.toggle('is-open', open);
            orderRow.querySelector('.order-caret').setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        // admin inventory: Add Product / Edit open the olive pop-up, filled from data-product
        var productBtn = event.target.closest('[data-product-open]');
        var productForm = document.getElementById('productFormModal');
        if (productBtn && productForm && window.bootstrap && !event.ctrlKey && !event.metaKey) {
            event.preventDefault();
            fillProductForm(productForm, JSON.parse(productBtn.getAttribute('data-product') || 'null'));
            bootstrap.Modal.getOrCreateInstance(productForm).show();
        }
    });

    function fillProductForm(modal, p) {
        var form = modal.querySelector('form');
        var title = modal.querySelector('#productFormTitle');
        var preview = modal.querySelector('[data-upload-preview]');
        form.action = p ? p.action : form.getAttribute('data-new-action') || form.action;
        ['name', 'description', 'price', 'stock', 'category_id'].forEach(function (name) {
            form.elements[name].value = p && p[name] !== null ? p[name] : '';
        });
        form.elements.image.value = '';
        form.querySelectorAll('.invalid-feedback').forEach(function (el) { el.remove(); });
        title.textContent = title.getAttribute(p ? 'data-edit' : 'data-add');
        preview.hidden = !p;
        if (p) preview.src = p.image;
        modal.querySelector('[data-upload-name]').textContent = p ? 'Upload a new photo (or keep this one)' : 'Upload photo';
    }

    // show the picked photo in the upload box
    document.addEventListener('change', function (event) {
        if (event.target.name !== 'image' || !event.target.files || !event.target.files[0]) return;
        var box = event.target.form.querySelector('.upload-box');
        if (!box) return;
        var preview = box.querySelector('[data-upload-preview]');
        preview.src = URL.createObjectURL(event.target.files[0]);
        preview.hidden = false;
        box.querySelector('[data-upload-name]').textContent = event.target.files[0].name;
    });

    // a pop-up that should be open when the page loads (ex. the product form came back with errors)
    document.addEventListener('DOMContentLoaded', function () {
        var auto = document.querySelector('.modal[data-open-on-load]');
        if (auto && window.bootstrap) bootstrap.Modal.getOrCreateInstance(auto).show();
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
                document.querySelectorAll('[data-cart-total]').forEach(function (el) { el.textContent = data.total; });
                document.querySelectorAll('[data-cart-count]').forEach(function (el) { el.textContent = data.cart_count; });
                var dot = document.querySelector('.count-dot');
                if (dot) dot.textContent = data.cart_count;
            }).catch(function () { window.location.reload(); });
        }, 400);
    }

    // checkout: buy now has 1 item, so the totals are just price x qty (the server works it out again)
    function buyNowTotals(box) {
        var form = box.closest('[data-checkout]');
        var unit = parseFloat(form.getAttribute('data-unit')) || 0;
        var qty = Math.max(1, parseInt(box.value, 10) || 1);
        var peso = '\u20B1' + (unit * qty).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        form.querySelector('[data-line-total]').textContent = peso;
        form.querySelectorAll('[data-cart-total]').forEach(function (el) { el.textContent = peso; });
        form.querySelectorAll('[data-cart-count]').forEach(function (el) { el.textContent = qty; });
    }

    // checkout: show only the parts that go with what's picked
    // data-show-when="fulfillment=delivery" shows that block only when the delivery radio is on
    function syncCheckout(form) {
        var pick = function (name) {
            var on = form.querySelector('input[name="' + name + '"]:checked');
            return on ? on.value : '';
        };
        var cash = form.querySelector('input[name="payment_method"][value="cash_pickup"]');
        var isPickup = pick('fulfillment') === 'pickup';
        if (cash) {
            cash.disabled = !isPickup;
            if (!isPickup && cash.checked) form.querySelector('input[name="payment_method"][value="ewallet"]').checked = true;
        }
        form.querySelectorAll('[data-show-when]').forEach(function (block) {
            var rule = block.getAttribute('data-show-when').split('=');
            block.classList.toggle('d-none', pick(rule[0]) !== rule[1]);
        });
        var f = form.querySelector('[data-summary="fulfillment"]');
        if (f) f.textContent = isPickup ? 'Pickup' : 'Delivery';
        var p = form.querySelector('[data-summary="payment_method"]');
        if (p) p.textContent = pick('payment_method') === 'cash_pickup' ? 'Cash on Pickup' : 'E-Wallet';
    }
    document.addEventListener('change', function (event) {
        var form = event.target.closest('[data-checkout]');
        if (form && event.target.type === 'radio') syncCheckout(form);
        if (form && event.target.closest('[data-buynow-qty]')) buyNowTotals(event.target);
    });
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.querySelector('[data-checkout]');
        if (form) syncCheckout(form);
    });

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
