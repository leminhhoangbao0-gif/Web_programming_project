<div class="shop-card shop-empty">
    <p>Đang đồng bộ giỏ hàng của bạn...</p>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var target = '<?= e(url('/checkout', ['synced' => 1])) ?>';
        window.AtlasCart.mergeIfNeeded()
            .catch(function () { return null; })
            .then(function () { window.location.replace(target); });
    });
</script>
