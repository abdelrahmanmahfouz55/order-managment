<?php

namespace App\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\PaymentResult;
use Illuminate\Support\Str;

class CreditCardGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $secret,
    ) {}

    public function process(float $amount, array $data): PaymentResult
    {
        // Simulate credit card processing
        $transactionId = 'CC-' . strtoupper(Str::random(16));

        $gatewayResponse = [
            'gateway' => $this->getName(),
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'currency' => 'USD',
            'last_four' => $data['card_last_four'] ?? '****',
            'timestamp' => now()->toIso8601String(),
        ];

        // Simulate a rare failure for testing purposes
        if (isset($data['simulate_failure']) && $data['simulate_failure']) {
            return PaymentResult::failure('Card declined by issuing bank.', $gatewayResponse);
        }

        return PaymentResult::success($transactionId, $gatewayResponse);
    }

    public function getName(): string
    {
        return 'credit_card';
    }
}
