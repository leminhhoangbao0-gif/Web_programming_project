(function () {
    'use strict';

    var list = document.querySelector('[data-cart-list]');
    var summary = document.querySelector('[data-cart-summary]');
    if (!list || !window.AtlasCart) return;

    var baseMeta = document.querySelector('meta[name="base-url"]');
    var BASE = baseMeta ? baseMeta.getAttribute('content') : '';

    function money(v) {
        return Number(v).toLocaleString('vi-VN') + ' ₫';
    }

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function render(cart) {
        var notices = document.querySelector('[data-cart-notices]');
        if (notices) {
            notices.innerHTML = (cart.notices || []).map(function (n) {
                return '<div class="shop-alert shop-alert--warning">' + esc(n) + '</div>';
            }).join('');
        }

        if (!cart.items.length) {
            list.innerHTML = '<div class="shop-empty"><p>Giỏ hàng của bạn đang trống.</p>' +
                '<a href="' + BASE + '/products" class="shop-btn shop-btn--primary">Mua sắm ngay</a></div>';
            summary.hidden = true;
            return;
        }

        list.innerHTML = cart.items.map(function (i) {
            return '<div class="shop-cart-row" data-row="' + i.product_id + '">' +
                '<a href="' + esc(i.url) + '"><img src="' + esc(i.image_url) + '" alt=""></a>' +
                '<div class="shop-cart-row__info"><a href="' + esc(i.url) + '" class="shop-cart-row__name">' + esc(i.name) + '</a>' +
                '<span class="shop-muted">' + money(i.unit_price) + '</span>' +
                (i.adjusted ? '<span class="shop-text-error">Số lượng đã giảm theo tồn kho</span>' : '') + '</div>' +
                '<div class="shop-qty"><button type="button" data-dec="' + i.product_id + '">−</button>' +
                '<input type="number" min="1" max="' + Math.min(99, i.stock) + '" value="' + i.quantity + '" data-qty-for="' + i.product_id + '">' +
                '<button type="button" data-inc="' + i.product_id + '"' + (i.quantity >= i.stock ? ' disabled' : '') + '>+</button></div>' +
                '<strong class="shop-cart-row__total">' + money(i.line_total) + '</strong>' +
                '<button type="button" class="shop-cart-row__remove" data-remove="' + i.product_id + '" aria-label="Xóa">✕</button>' +
                '</div>';
        }).join('');

        summary.hidden = false;
        summary.querySelector('[data-cart-subtotal]').textContent = money(cart.subtotal);
        summary.querySelector('[data-cart-total-count]').textContent = cart.count;

        var checkout = summary.querySelector('[data-checkout-link]');
        if (document.body.dataset.auth !== '1') {
            checkout.href = BASE + '/login?redirect=' + encodeURIComponent('/checkout');
            checkout.textContent = 'Đăng nhập để thanh toán';
        }
    }

    function run(promise) {
        list.classList.add('is-loading');
        promise.then(render).catch(function (err) {
            window.AtlasCart.toast(err.message, 'error');
        }).finally(function () {
            list.classList.remove('is-loading');
        });
    }

    list.addEventListener('click', function (e) {
        var t = e.target;
        var input;
        if (t.dataset.inc) {
            input = list.querySelector('[data-qty-for="' + t.dataset.inc + '"]');
            run(window.AtlasCart.update(t.dataset.inc, parseInt(input.value, 10) + 1));
        } else if (t.dataset.dec) {
            input = list.querySelector('[data-qty-for="' + t.dataset.dec + '"]');
            var next = parseInt(input.value, 10) - 1;
            if (next < 1 && !confirm('Xóa sản phẩm khỏi giỏ hàng?')) return;
            run(window.AtlasCart.update(t.dataset.dec, next));
        } else if (t.dataset.remove) {
            run(window.AtlasCart.remove(t.dataset.remove));
        }
    });

    list.addEventListener('change', function (e) {
        var id = e.target.dataset.qtyFor;
        if (id) run(window.AtlasCart.update(id, parseInt(e.target.value, 10) || 0));
    });

    var start = document.body.dataset.auth === '1'
        ? window.AtlasCart.mergeIfNeeded().then(function (merged) { return merged || window.AtlasCart.get(); })
        : window.AtlasCart.get();
    run(start);
})();
