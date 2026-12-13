<?php
declare(strict_types=1);

namespace Atlas\Controllers\Shop;

use Atlas\Core\Csrf;
use Atlas\Core\Request;
use Atlas\Core\Response;
use Atlas\Core\Session;
use Atlas\Core\Validator;
use Atlas\Core\View;
use Atlas\Repositories\AddressRepository;
use Atlas\Repositories\ProductRepository;
use Atlas\Services\AuthService;
use Atlas\Services\CheckoutService;
use Atlas\Services\PaymentService;
use DomainException;

final class CheckoutController
{
    public function show(Request $req): void
    {
        $user = (new AuthService())->currentUser();
        $summary = (new CheckoutService())->summary($user->id);

        if ($summary['cart']->isEmpty()) {
            if ($req->query('synced') === '1') {
                Session::flash('error', 'Giỏ hàng của bạn đang trống.');
                Response::redirect('/cart');
            }
            View::render('shop/checkout/syncing', ['title' => 'Thanh toán']);
            return;
        }

        View::render('shop/checkout/index', [
            'title'       => 'Thanh toán',
            'summary'     => $summary,
            'user'        => $user,
            'methods'     => (new PaymentService())->methods(),
            'extraCss'    => ['/assets/css/shop/account.css', '/assets/css/shop/catalog.css', '/assets/css/shop/cart.css'],
        ]);
    }

    public function store(Request $req): void
    {
        Csrf::verify($req);
        $user = (new AuthService())->currentUser();
        $back = '/checkout';

        $shipping = $this->shipping($req, $user->id);
        if (isset($shipping['errors'])) {
            Session::flash('errors', $shipping['errors']);
            Session::flash('old', $req->all());
            Response::redirect($back);
        }

        $service = new CheckoutService();
        try {
            $order = $service->placeOrder($user->id, $shipping, (string) $req->input('payment_method'));
        } catch (DomainException $e) {
            $code = $e->getMessage();
            $message = match (true) {
                $code === 'CART_EMPTY'             => 'Giỏ hàng trống hoặc đơn hàng đã được đặt.',
                $code === 'INSUFFICIENT_STOCK'     => 'Không đủ hàng cho: ' . $this->shortageText($service->lastShortages) . '. Vui lòng cập nhật giỏ hàng.',
                $code === 'INVALID_PAYMENT_METHOD' => 'Vui lòng chọn phương thức thanh toán hợp lệ.',
                default                            => 'Không thể đặt hàng, vui lòng thử lại.',
            };
            Session::flash('error', $message);
            Session::flash('old', $req->all());
            Response::redirect($code === 'CART_EMPTY' || $code === 'INSUFFICIENT_STOCK' ? '/cart' : $back);
        }

        if ($order->paymentMethod === 'cod') {
            Response::redirect('/order/success/' . $order->orderCode);
        }
        Response::redirect('/payment/' . $order->orderCode);
    }

    private function shipping(Request $req, int $userId): array
    {
        $common = (new Validator($req->all()))
            ->in('delivery_option', ['standard'], 'Hình thức giao hàng')
            ->required('payment_method', 'Phương thức thanh toán')
            ->maxLength('customer_note', 500, 'Ghi chú');

        $addressId = (string) $req->input('address_id', 'new');
        if ($addressId !== 'new' && $addressId !== '') {
            $address = (new AddressRepository())->findForUser((int) $addressId, $userId);
            if ($address === null) {
                return ['errors' => ['address_id' => 'Địa chỉ đã chọn không hợp lệ.']];
            }
            if (!$common->passes()) {
                return ['errors' => $common->errors()];
            }
            return [
                'ship_name'       => $address->recipientName,
                'ship_phone'      => $address->phone,
                'ship_address'    => $address->fullText(),
                'delivery_option' => 'standard',
                'customer_note'   => (string) $req->input('customer_note', ''),
            ];
        }

        $v = (new Validator($req->all()))
            ->required('recipient_name', 'Tên người nhận')->maxLength('recipient_name', 100, 'Tên người nhận')
            ->required('phone', 'Số điện thoại')->phoneVn('phone', 'Số điện thoại')
            ->required('address_line', 'Địa chỉ')->maxLength('address_line', 255, 'Địa chỉ')
            ->maxLength('ward', 100, 'Phường/Xã')
            ->maxLength('district', 100, 'Quận/Huyện')
            ->required('city', 'Tỉnh/Thành phố')->maxLength('city', 100, 'Tỉnh/Thành phố');

        $errors = $v->errors() + $common->errors();
        if ($errors) {
            return ['errors' => $errors];
        }

        $data = $v->validated();
        if ($req->input('save_address') === '1') {
            (new AddressRepository())->create($userId, $data);
        }

        $parts = array_filter([$data['address_line'], $data['ward'] ?? '', $data['district'] ?? '', $data['city']], static fn($p) => $p !== null && $p !== '');
        return [
            'ship_name'       => $data['recipient_name'],
            'ship_phone'      => $data['phone'],
            'ship_address'    => implode(', ', $parts),
            'delivery_option' => 'standard',
            'customer_note'   => (string) $req->input('customer_note', ''),
        ];
    }

    private function shortageText(array $shortages): string
    {
        $products = (new ProductRepository())->findManyByIds(array_keys($shortages));
        $parts = [];
        foreach ($shortages as $productId => $available) {
            $parts[] = ($products[$productId]->name ?? '#' . $productId) . ' (còn ' . $available . ')';
        }
        return implode(', ', $parts);
    }
}
