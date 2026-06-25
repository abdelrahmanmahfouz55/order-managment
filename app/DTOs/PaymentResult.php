<?php

namespace App\DTOs;

class PaymentResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $transactionId,
        public readonly string $message,
        public readonly array $gatewayResponse = [],
    ) {}

    public static function success(string $transactionId, array $gatewayResponse = []): self
    {
        return new self(
            success: true,
            transactionId: $transactionId,
            message: 'Payment processed successfully.',
            gatewayResponse: $gatewayResponse,
        );
    }

    public static function failure(string $message, array $gatewayResponse = []): self
    {
        return new self(
            success: false,
            transactionId: '',
            message: $message,
            gatewayResponse: $gatewayResponse,
        );
    }
}
