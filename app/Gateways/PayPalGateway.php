<?php

namespace App\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\PaymentResult;
use Illuminate\Support\Str;

class PayPalGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
    ) {}

    public function process(float $amount, array $data): PaymentResult
    {
        // Simulate PayPal payment processing
        $transactionId = 'PP-' . strtoupper(Str::random(16));

        $gatewayResponse = [
            'gateway' => $this->getName(),
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'currency' => 'USD',
            'payer_email' => $data['payer_email'] ?? null,
            'status' => 'COMPLETED',
            'timestamp' => now()->toIso8601String(),
        ];

        if (isset($data['simulate_failure']) && $data['simulate_failure']) {
            return PaymentResult::failure('PayPal payment was declined.', $gatewayResponse);
        }

        return PaymentResult::success($transactionId, $gatewayResponse);
    }

    public function getName(): string
    {
        return 'paypal';
    }
}
