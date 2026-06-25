<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
    ) {}

    public function process(Order $order, string $paymentMethod, array $gatewayData = []): Payment
    {
        $gateway = $this->gatewayManager->gateway($paymentMethod);
        $result = $gateway->process((float) $order->total, $gatewayData);

        return DB::transaction(function () use ($order, $paymentMethod, $result) {
            return Payment::create([
                'order_id' => $order->id,
                'payment_method' => $paymentMethod,
                'amount' => $order->total,
                'status' => $result->success ? 'successful' : 'failed',
                'transaction_id' => $result->transactionId ?: null,
                'gateway_response' => $result->gatewayResponse,
            ]);
        });
    }

    /** @return array<string> */
    public function availableGateways(): array
    {
        return $this->gatewayManager->available();
    }
}
