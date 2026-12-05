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
        shrinkPhoto(event.target);
    });

    // phone photos are often 3-8 MB but the server only takes 2 MB, so big ones get made smaller here first.
    // if anything goes wrong the original file stays and the server still checks the size
    function shrinkPhoto(input) {
        var file = input.files[0];
        var maxSide = 1600;
        if (!window.DataTransfer || !/^image\/(jpeg|png|webp)$/.test(file.type)) return;
        var submit = input.form.querySelector('[type="submit"]');
        var img = new Image();
        img.onload = function () {
            URL.revokeObjectURL(img.src);
            if (file.size <= 1.5 * 1024 * 1024 && img.width <= maxSide && img.height <= maxSide) return;
            var scale = Math.min(1, maxSide / Math.max(img.width, img.height));
            var canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff'; // jpg has no see-through parts, so fill them white
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            if (submit) submit.disabled = true;
            canvas.toBlob(function (blob) {
                if (submit) submit.disabled = false;
                if (!blob || blob.size >= file.size || input.files[0] !== file) return;
                var name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                var list = new DataTransfer();
                list.items.add(new File([blob], name, { type: 'image/jpeg' }));
                input.files = list.files;
            }, 'image/jpeg', 0.85);
        };
        img.onerror = function () { URL.revokeObjectURL(img.src); };
        img.src = URL.createObjectURL(file);
    }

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
        stock.textContent = p.stockLabel;
        stock.setAttribute('data-state', p.stockState);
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
                setCartBadge(data.cart_count, false);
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
        var isPickup = pick('fulfillment') === 'pickup';
        // a payment that only works for one kind of order has data-only-for="pickup" (PAYMENT_ONLY_FOR in states.php)
        form.querySelectorAll('input[data-only-for]').forEach(function (radio) {
            radio.disabled = radio.getAttribute('data-only-for') !== pick('fulfillment');
            if (radio.disabled && radio.checked) {
                var fallback = form.querySelector('input[name="' + radio.name + '"]:not([data-only-for])');
                if (fallback) fallback.checked = true;
            }
        });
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

    // ---------- submit buttons: idle -> busy (-> done) ----------
    // the button that was pressed gets data-state="busy" (a spinner in app.css) so people can see
    // something is happening and can't send the same form twice. add to cart skips the reload (below)
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented || (form.method || '').toLowerCase() !== 'post') return;
        if (form.getAttribute('data-state') === 'busy') { event.preventDefault(); return; }
        var button = event.submitter || form.querySelector('[type="submit"]');

        if (button && button.hasAttribute('data-ajax-cart') && window.fetch) {
            event.preventDefault();
            addToCart(form, button);
            return;
        }
        form.setAttribute('data-state', 'busy');
        if (button) button.setAttribute('data-state', 'busy');
    });
    // coming back with the back button shows the old page, so put the buttons back to normal
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-state="busy"]').forEach(function (el) { el.removeAttribute('data-state'); });
    });

    function addToCart(form, button) {
        var label = button.innerHTML;
        button.setAttribute('data-state', 'busy');
        fetch(button.getAttribute('formaction') || form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (response) { return response.json(); }).then(function (data) {
            if (!data.ok) throw new Error(data.error || 'Could not add that to your cart.');
            button.setAttribute('data-state', 'done');
            button.innerHTML = button.classList.contains('cart-mini') ? '<i class="bi bi-check-lg"></i>' : '<i class="bi bi-check-lg me-1"></i>Added';
            setCartBadge(data.cart_count, true);
            showToast('success', data.message);
            var modal = button.closest('.modal');
            if (modal && window.bootstrap) setTimeout(function () { bootstrap.Modal.getOrCreateInstance(modal).hide(); }, 700);
            setTimeout(function () { button.removeAttribute('data-state'); button.innerHTML = label; }, 1600);
        }).catch(function (error) {
            button.removeAttribute('data-state');
            button.innerHTML = label;
            showToast('error', error.message || 'Could not add that to your cart. Try again.');
        });
    }

    // the red number on the cart icon. bump = make it hop
    function setCartBadge(count, bump) {
        var cart = document.querySelector('.icon-btn[data-cart-link]');
        if (!cart) return;
        var dot = cart.querySelector('.count-dot');
        if (!dot && count > 0) {
            dot = document.createElement('span');
            dot.className = 'count-dot';
            cart.appendChild(dot);
        }
        if (dot) {
            dot.textContent = count;
            dot.hidden = count < 1;
        }
        cart.setAttribute('aria-label', 'Cart, ' + count + ' items');
        if (bump && dot) {
            dot.classList.remove('is-bumping');
            cart.classList.remove('is-wiggling');
            void dot.offsetWidth;
            dot.classList.add('is-bumping');
            cart.classList.add('is-wiggling');
        }
    }

    // ---------- toasts (views/_flashes.php) ----------
    function hideToast(toast) {
        toast.classList.add('is-leaving');
        setTimeout(function () { toast.remove(); }, 350);
    }
    function armToast(toast) {
        if (toast.hasAttribute('data-autohide')) setTimeout(function () { hideToast(toast); }, 5000);
    }
    window.showToast = function (type, message) {
        var stack = document.querySelector('[data-toast-stack]');
        if (!stack) return;
        var icons = { success: 'bi-check-circle-fill', error: 'bi-exclamation-circle-fill', info: 'bi-info-circle-fill' };
        var toast = document.createElement('div');
        toast.className = 'mimi-toast';
        toast.setAttribute('data-state', type);
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        if (type !== 'error') toast.setAttribute('data-autohide', '');
        toast.innerHTML = '<i class="bi ' + (icons[type] || icons.info) + '" aria-hidden="true"></i><span></span>' +
            '<button type="button" class="mimi-toast-close" data-toast-close aria-label="Close"><i class="bi bi-x-lg"></i></button>';
        toast.querySelector('span').textContent = message;
        stack.appendChild(toast);
        armToast(toast);
    };
    document.addEventListener('click', function (event) {
        var close = event.target.closest('[data-toast-close]');
        if (close) hideToast(close.closest('.mimi-toast'));
    });

    // ---------- motion (skipped when the device asks for less motion) ----------
    var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.mimi-toast').forEach(armToast);
        if (calm) return;

        // product grids: cards come in one after another as they scroll into view
        if ('IntersectionObserver' in window) {
            var seen = new IntersectionObserver(function (entries) {
                var batch = 0;
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    entry.target.style.transitionDelay = Math.min(batch++ * 70, 420) + 'ms';
                    entry.target.classList.add('is-in');
                    seen.unobserve(entry.target);
                });
            }, { rootMargin: '0px 0px -40px 0px' });
            document.querySelectorAll('[data-reveal-group] > *').forEach(function (el) { seen.observe(el); });
        } else {
            document.documentElement.classList.remove('has-motion');
        }

        // admin charts: bars grow in one after another
        [['.status-bar > span', 70], ['.week-bar > span', 90], ['.sales-plot .day > span', 22]].forEach(function (pair) {
            document.querySelectorAll(pair[0]).forEach(function (bar, i) { bar.style.animationDelay = (i * pair[1]) + 'ms'; });
        });

        // dashboard numbers count up from 0 (keeps the peso sign and commas)
        document.querySelectorAll('[data-count-up]').forEach(function (el) {
            var match = el.textContent.trim().match(/^(\D*)([\d,]+)(.*)$/);
            if (!match) return;
            var target = parseInt(match[2].replace(/,/g, ''), 10);
            var start = performance.now();
            var tick = function (now) {
                var t = Math.min(1, (now - start) / 900);
                var eased = 1 - Math.pow(1 - t, 3);
                el.textContent = match[1] + Math.round(target * eased).toLocaleString('en-PH') + match[3];
                if (t < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        });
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
