(function () {
    'use strict';

    document.querySelectorAll('[data-auto-submit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    document.querySelectorAll('[data-qty]').forEach(function (box) {
        var input = box.querySelector('[data-qty-input]');
        var clamp = function (v) {
            var max = parseInt(input.max, 10) || 99;
            return Math.min(max, Math.max(1, parseInt(v, 10) || 1));
        };
        box.querySelector('[data-qty-minus]').addEventListener('click', function () { input.value = clamp(input.value - 1); });
        box.querySelector('[data-qty-plus]').addEventListener('click', function () { input.value = clamp(parseInt(input.value, 10) + 1); });
        input.addEventListener('change', function () { input.value = clamp(input.value); });
    });

    document.querySelectorAll('[data-slider]').forEach(function (slider) {
        var track = slider.querySelector('[data-slider-track]');
        var count = track.children.length;
        var index = 0;
        var go = function (i) {
            index = (i + count) % count;
            track.style.transform = 'translateX(-' + (index * 100) + '%)';
        };
        var prev = slider.querySelector('[data-slider-prev]');
        var next = slider.querySelector('[data-slider-next]');
        if (prev) prev.addEventListener('click', function () { go(index - 1); });
        if (next) next.addEventListener('click', function () { go(index + 1); });
        if (count > 1) setInterval(function () { go(index + 1); }, 6000);
    });
})();
