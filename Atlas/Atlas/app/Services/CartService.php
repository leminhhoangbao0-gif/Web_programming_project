<?php
declare(strict_types=1);

namespace Atlas\Services;

use Atlas\Models\Cart;
use Atlas\Models\CartItem;
use Atlas\Repositories\CartRepository;
use Atlas\Repositories\ProductRepository;
use DomainException;

final class CartService
{
    private const MAX_QTY = 99;

    private CartRepository $carts;
    private ProductRepository $products;

    public function __construct()
    {
        $this->carts    = new CartRepository();
        $this->products = new ProductRepository();
    }

    public function getCart(int $userId): Cart
    {
        $cartId = $this->carts->getOrCreateCartId($userId);
        $saved  = $this->carts->items($cartId);
        $cart   = $this->hydrate($saved);
        $cart->id     = $cartId;
        $cart->userId = $userId;

        $kept = $cart->quantities();
        foreach ($saved as $productId => $qty) {
            if (($kept[$productId] ?? 0) !== $qty) {
                $this->carts->setQuantity($cartId, $productId, $kept[$productId] ?? 0);
            }
        }
        return $cart;
    }

    public function add(int $userId, int $productId, int $qty): Cart
    {
        $product = $this->products->findById($productId);
        if ($product === null || !$product->isPublic()) {
            throw new DomainException('PRODUCT_UNAVAILABLE');
        }
        if ($product->stockQuantity <= 0) {
            throw new DomainException('OUT_OF_STOCK');
        }

        $cartId  = $this->carts->getOrCreateCartId($userId);
        $current = $this->carts->items($cartId)[$productId] ?? 0;
        $wanted  = $current + max(1, $qty);
        $final   = min($wanted, $product->stockQuantity, self::MAX_QTY);
        $this->carts->setQuantity($cartId, $productId, $final);

        $cart = $this->getCart($userId);
        if ($final < $wanted) {
            $cart->notices[] = '"' . $product->name . '" chỉ còn ' . $product->stockQuantity . ' sản phẩm, số lượng đã được điều chỉnh.';
            foreach ($cart->items as $item) {
                if ($item->productId === $productId) {
                    $item->adjusted = true;
                }
            }
        }
        return $cart;
    }

    public function update(int $userId, int $productId, int $qty): Cart
    {
        if ($qty <= 0) {
            return $this->remove($userId, $productId);
        }

        $product = $this->products->findById($productId);
        if ($product === null || !$product->isPublic()) {
            return $this->remove($userId, $productId);
        }

        $cartId = $this->carts->getOrCreateCartId($userId);
        $final  = min($qty, $product->stockQuantity, self::MAX_QTY);
        $this->carts->setQuantity($cartId, $productId, $final);

        $cart = $this->getCart($userId);
        if ($final < $qty) {
            $cart->notices[] = '"' . $product->name . '" chỉ còn ' . $product->stockQuantity . ' sản phẩm.';
        }
        return $cart;
    }

    public function remove(int $userId, int $productId): Cart
    {
        $cartId = $this->carts->getOrCreateCartId($userId);
        $this->carts->setQuantity($cartId, $productId, 0);
        return $this->getCart($userId);
    }

    public function clear(int $userId): void
    {
        $this->carts->clear($this->carts->getOrCreateCartId($userId));
    }

    public function mergeGuestCart(int $userId, array $guestItems): Cart
    {
        $cartId = $this->carts->getOrCreateCartId($userId);
        $saved  = $this->carts->items($cartId);
        $guest  = $this->normalize($guestItems);
        $products = $this->products->findManyByIds(array_keys($guest));
        $notices  = [];

        foreach ($guest as $productId => $qty) {
            $product = $products[$productId] ?? null;
            if ($product === null || !$product->isPublic() || $product->stockQuantity <= 0) {
                $notices[] = $product ? '"' . $product->name . '" hiện không còn bán nên không được thêm vào giỏ.' : 'Một sản phẩm không còn tồn tại đã bị bỏ qua.';
                continue;
            }
            $wanted = ($saved[$productId] ?? 0) + $qty;
            $final  = min($wanted, $product->stockQuantity, self::MAX_QTY);
            if ($final < $wanted) {
                $notices[] = '"' . $product->name . '" chỉ còn ' . $product->stockQuantity . ' sản phẩm, số lượng đã được điều chỉnh.';
            }
            $this->carts->setQuantity($cartId, $productId, $final);
        }

        $cart = $this->getCart($userId);
        $cart->notices = array_merge($notices, $cart->notices);
        return $cart;
    }

    public function previewGuestCart(array $guestItems): Cart
    {
        return $this->hydrate($this->normalize($guestItems));
    }

    private function hydrate(array $quantities): Cart
    {
        $cart = new Cart();
        $products = $this->products->findManyByIds(array_keys($quantities));

        foreach ($quantities as $productId => $qty) {
            $product = $products[$productId] ?? null;
            if ($product === null || !$product->isPublic()) {
                $cart->notices[] = $product ? '"' . $product->name . '" đã ngừng bán và được xóa khỏi giỏ.' : 'Một sản phẩm không còn tồn tại đã được xóa khỏi giỏ.';
                continue;
            }
            if ($product->stockQuantity <= 0) {
                $cart->notices[] = '"' . $product->name . '" đã hết hàng và được xóa khỏi giỏ.';
                continue;
            }

            $item = new CartItem($productId, min($qty, self::MAX_QTY), $product);
            if ($item->quantity > $product->stockQuantity) {
                $item->quantity = $product->stockQuantity;
                $item->adjusted = true;
                $cart->notices[] = '"' . $product->name . '" chỉ còn ' . $product->stockQuantity . ' sản phẩm, số lượng đã được điều chỉnh.';
            }
            $cart->items[] = $item;
        }
        return $cart;
    }

    private function normalize(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $productId = (int) ($item['product_id'] ?? 0);
            $qty       = (int) ($item['quantity'] ?? 0);
            if ($productId > 0 && $qty > 0) {
                $result[$productId] = min(($result[$productId] ?? 0) + $qty, self::MAX_QTY);
            }
        }
        return $result;
    }
}
