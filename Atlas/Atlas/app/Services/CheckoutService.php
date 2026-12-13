<?php
declare(strict_types=1);

namespace Atlas\Services;

use Atlas\Core\Config;
use Atlas\Core\Database;
use Atlas\Models\Order;
use Atlas\Repositories\AddressRepository;
use Atlas\Repositories\CartRepository;
use Atlas\Repositories\OrderRepository;
use Atlas\Repositories\PaymentRepository;
use Atlas\Repositories\ProductRepository;
use DomainException;

final class CheckoutService
{
    public array $lastShortages = [];

    public function summary(int $userId): array
    {
        $cart     = (new CartService())->getCart($userId);
        $subtotal = $cart->subtotal();
        $shipping = $cart->isEmpty() ? 0 : (int) Config::get('shop.shipping_fee', 30000);

        return [
            'cart'         => $cart,
            'subtotal'     => $subtotal,
            'shipping_fee' => $shipping,
            'discount'     => 0,
            'total'        => $subtotal + $shipping,
            'addresses'    => (new AddressRepository())->listByUser($userId),
        ];
    }

    public function placeOrder(int $userId, array $shipping, string $paymentMethod): Order
    {
        $this->lastShortages = [];
        if (!array_key_exists($paymentMethod, (new PaymentService())->methods())) {
            throw new DomainException('INVALID_PAYMENT_METHOD');
        }

        $orderId = Database::transaction(function () use ($userId, $shipping, $paymentMethod): int {
            $carts  = new CartRepository();
            $cartId = $carts->getOrCreateCartId($userId);
            $carts->lock($cartId);

            $quantities = $carts->items($cartId);
            if ($quantities === []) {
                throw new DomainException('CART_EMPTY');
            }

            $shortages = (new InventoryService())->findShortages($quantities, true);
            if ($shortages !== []) {
                $this->lastShortages = $shortages;
                throw new DomainException('INSUFFICIENT_STOCK');
            }

            $products = (new ProductRepository())->findManyByIds(array_keys($quantities));
            $items = [];
            $subtotal = 0;
            foreach ($quantities as $productId => $qty) {
                $product = $products[$productId];
                $line = $product->price * $qty;
                $subtotal += $line;
                $items[] = [
                    'product_id'   => $productId,
                    'product_name' => $product->name,
                    'unit_price'   => $product->price,
                    'quantity'     => $qty,
                    'line_total'   => $line,
                ];
            }

            $shippingFee = (int) Config::get('shop.shipping_fee', 30000);
            $total = $subtotal + $shippingFee;

            $orderId = (new OrderRepository())->create([
                'user_id'         => $userId,
                'subtotal'        => $subtotal,
                'shipping_fee'    => $shippingFee,
                'discount_amount' => 0,
                'tax_amount'      => 0,
                'total'           => $total,
                'ship_name'       => $shipping['ship_name'],
                'ship_phone'      => $shipping['ship_phone'],
                'ship_address'    => $shipping['ship_address'],
                'delivery_option' => $shipping['delivery_option'] ?? 'standard',
                'payment_method'  => $paymentMethod,
                'customer_note'   => ($shipping['customer_note'] ?? '') !== '' ? $shipping['customer_note'] : null,
            ], $items);

            (new PaymentRepository())->create($orderId, $paymentMethod, $total);
            $carts->clear($cartId);

            return $orderId;
        });

        $order = (new OrderRepository())->findById($orderId);
        if ($order === null) {
            throw new DomainException('ORDER_NOT_FOUND');
        }
        return $order;
    }
}
