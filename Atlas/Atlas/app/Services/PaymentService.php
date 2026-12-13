<?php
declare(strict_types=1);

namespace Atlas\Services;

use Atlas\Core\Database;
use Atlas\Models\Order;
use Atlas\Models\Payment;
use Atlas\Repositories\OrderRepository;
use Atlas\Repositories\PaymentRepository;
use DomainException;

final class PaymentService
{
    public function methods(): array
    {
        return [
            'cod'          => 'Thanh toán khi nhận hàng (COD)',
            'bank_qr'      => 'Chuyển khoản ngân hàng / QR',
            'mock_ewallet' => 'Ví điện tử (mô phỏng)',
        ];
    }

    public function simulate(Order $order, string $outcome): Payment
    {
        if ($order->paymentMethod === 'cod') {
            throw new DomainException('INVALID_PAYMENT_METHOD');
        }
        if ($order->status === 'cancelled' || in_array($order->paymentStatus, ['paid', 'refunded'], true)) {
            throw new DomainException('PAYMENT_NOT_ALLOWED');
        }
        $outcome = $outcome === 'success' ? 'success' : 'failed';

        return Database::transaction(function () use ($order, $outcome): Payment {
            $payments = new PaymentRepository();
            $latest = $payments->latestForOrder($order->id);
            $paymentId = ($latest !== null && $latest->status === 'pending')
                ? $latest->id
                : $payments->create($order->id, $order->paymentMethod, $order->total);

            $ref = 'SIM-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $payments->updateStatus($paymentId, $outcome, $ref);
            (new OrderRepository())->setPaymentStatus($order->id, $outcome === 'success' ? 'paid' : 'failed');

            $payment = $payments->latestForOrder($order->id);
            if ($payment === null) {
                throw new DomainException('PAYMENT_NOT_FOUND');
            }
            return $payment;
        });
    }
}
