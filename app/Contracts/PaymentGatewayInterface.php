<?php

namespace App\Contracts;

use App\DTOs\PaymentResult;

interface PaymentGatewayInterface
{
    /**
     * Process a payment for the given amount with the provided data.
     *
     * @param  float  $amount
     * @param  array<string, mixed>  $data
     */
    public function process(float $amount, array $data): PaymentResult;

    /**
     * The gateway identifier (e.g. "credit_card", "paypal").
     */
    public function getName(): string;
}
