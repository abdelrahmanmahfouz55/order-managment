<?php

namespace App\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\PaymentResult;
use Illuminate\Support\Str;

class StripeGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $key,
        private readonly string $secret,
    ) {}

    public function process(float $amount, array $data): PaymentResult
    {
        // Simulate Stripe payment processing
        $transactionId = 'STR-' . strtoupper(Str::random(16));

        $gatewayResponse = [
            'gateway' => $this->getName(),
            'charge_id' => 'ch_' . Str::random(24),
            'transaction_id' => $transactionId,
            'amount' => $amount * 100, // Stripe uses cents
            'currency' => 'usd',
            'status' => 'succeeded',
            'timestamp' => now()->toIso8601String(),
        ];

        if (isset($data['simulate_failure']) && $data['simulate_failure']) {
            return PaymentResult::failure('Your card has insufficient funds.', $gatewayResponse);
        }

        return PaymentResult::success($transactionId, $gatewayResponse);
    }

    public function getName(): string
    {
        return 'stripe';
    }
}
