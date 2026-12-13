(function () {
    'use strict';

    var STORAGE_KEY = 'atlas_cart_v1';
    var MAX_QTY = 99;
    var baseMeta = document.querySelector('meta[name="base-url"]');
    var BASE = baseMeta ? baseMeta.getAttribute('content') : '';
    var lastCount = 0;
    var mergePromise = null;

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function isAuth() {
        return document.body && document.body.dataset.auth === '1';
    }

    function readLocal() {
        try {
            var items = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
            if (!Array.isArray(items)) return [];
            return items
                .map(function (i) { return { product_id: parseInt(i.product_id, 10), quantity: parseInt(i.quantity, 10) }; })
                .filter(function (i) { return i.product_id > 0 && i.quantity > 0; });
        } catch (e) {
            return [];
        }
    }

    function writeLocal(items) {
        try {
            if (items.length) {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
            } else {
                localStorage.removeItem(STORAGE_KEY);
            }
        } catch (e) {}
    }

    function emptyCart() {
        return { items: [], subtotal: 0, count: 0, notices: [] };
    }

    function api(method, path, body) {
        return fetch(BASE + path, {
            method: method,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken()
            },
            body: body ? JSON.stringify(body) : undefined
        }).then(function (res) {
            return res.json().catch(function () {
                return { ok: false, error: { code: 'NETWORK', message: 'Không kết nối được máy chủ.' } };
            });
        }).then(function (payload) {
            if (!payload.ok) {
                var err = new Error((payload.error && payload.error.message) || 'Có lỗi xảy ra.');
                err.code = payload.error && payload.error.code;
                throw err;
            }
            return payload.data;
        });
    }

    function setBadge(count) {
        lastCount = count;
        document.querySelectorAll('[data-cart-count]').forEach(function (el) {
            el.textContent = String(count);
        });
    }

    function publish(cart) {
        setBadge(cart.count || 0);
        document.dispatchEvent(new CustomEvent('atlas:cart', { detail: cart }));
        return cart;
    }

    function guestPreview() {
        var items = readLocal();
        if (!items.length) return Promise.resolve(publish(emptyCart()));
        return api('POST', '/api/cart/preview', { items: items }).then(function (cart) {
            writeLocal(cart.items.map(function (i) { return { product_id: i.product_id, quantity: i.quantity }; }));
            return publish(cart);
        });
    }

    function guestSet(productId, qty, mode) {
        var items = readLocal();
        var found = items.find(function (i) { return i.product_id === productId; });
        if (mode === 'add') {
            if (found) found.quantity = Math.min(MAX_QTY, found.quantity + qty);
            else items.push({ product_id: productId, quantity: Math.min(MAX_QTY, qty) });
        } else if (qty <= 0) {
            items = items.filter(function (i) { return i.product_id !== productId; });
        } else if (found) {
            found.quantity = Math.min(MAX_QTY, qty);
        }
        writeLocal(items);
        return guestPreview();
    }

    function toast(message, type) {
        var box = document.createElement('div');
        box.textContent = message;
        box.setAttribute('role', 'status');
        box.style.cssText = 'position:fixed;right:16px;bottom:16px;z-index:9999;max-width:320px;padding:12px 16px;border-radius:8px;' +
            'box-shadow:0 4px 12px rgba(0,0,0,.15);font-weight:500;color:#fff;background:' + (type === 'error' ? '#b91c1c' : '#166534');
        document.body.appendChild(box);
        setTimeout(function () { box.remove(); }, 3000);
    }

    var AtlasCart = {
        add: function (productId, qty) {
            productId = parseInt(productId, 10);
            qty = Math.max(1, parseInt(qty || 1, 10));
            if (isAuth()) {
                return api('POST', '/api/cart/items', { product_id: productId, quantity: qty }).then(publish);
            }
            return guestSet(productId, qty, 'add');
        },
        update: function (productId, qty) {
            productId = parseInt(productId, 10);
            qty = parseInt(qty, 10) || 0;
            if (isAuth()) {
                return api('POST', '/api/cart/items/update', { product_id: productId, quantity: qty }).then(publish);
            }
            return guestSet(productId, qty, 'set');
        },
        remove: function (productId) {
            productId = parseInt(productId, 10);
            if (isAuth()) {
                return api('POST', '/api/cart/items/remove', { product_id: productId }).then(publish);
            }
            return guestSet(productId, 0, 'set');
        },
        get: function () {
            if (isAuth()) {
                return api('GET', '/api/cart').then(publish);
            }
            return guestPreview();
        },
        count: function () {
            if (!isAuth()) {
                lastCount = readLocal().reduce(function (sum, i) { return sum + i.quantity; }, 0);
            }
            setBadge(lastCount);
            return lastCount;
        },
        mergeIfNeeded: function () {
            if (mergePromise) return mergePromise;
            var items = readLocal();
            if (!isAuth() || !items.length) return Promise.resolve(null);
            mergePromise = api('POST', '/api/cart/merge', { items: items }).then(function (cart) {
                writeLocal([]);
                if (cart.notices && cart.notices.length) toast(cart.notices.join(' '), 'error');
                return publish(cart);
            });
            return mergePromise;
        },
        toast: toast
    };

    window.AtlasCart = AtlasCart;

    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-add-to-cart]');
        if (!btn || btn.disabled) return;
        event.preventDefault();

        var qty = 1;
        var source = btn.getAttribute('data-qty-source');
        if (source && document.querySelector(source)) {
            qty = parseInt(document.querySelector(source).value, 10) || 1;
        }

        btn.disabled = true;
        AtlasCart.add(btn.getAttribute('data-product-id'), qty).then(function (cart) {
            if (cart.notices && cart.notices.length) {
                toast(cart.notices[cart.notices.length - 1], 'error');
            } else {
                toast('Đã thêm vào giỏ hàng.');
            }
        }).catch(function (err) {
            toast(err.message, 'error');
        }).finally(function () {
            btn.disabled = false;
        });
    });

    document.addEventListener('DOMContentLoaded', function () {
        AtlasCart.count();
        if (document.querySelector('[data-cart-page]')) return;
        if (isAuth()) {
            AtlasCart.mergeIfNeeded().then(function (merged) {
                if (!merged) return AtlasCart.get();
            }).catch(function () {});
        }
    });
})();
