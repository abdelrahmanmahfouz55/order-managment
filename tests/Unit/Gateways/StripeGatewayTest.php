<?php

namespace Tests\Unit\Gateways;

use App\Gateways\StripeGateway;
use PHPUnit\Framework\TestCase;

class StripeGatewayTest extends TestCase
{
    private StripeGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new StripeGateway('sk_test_key', 'sk_test_secret');
    }

    public function test_returns_correct_name(): void
    {
        $this->assertSame('stripe', $this->gateway->getName());
    }

    public function test_processes_payment_successfully(): void
    {
        $result = $this->gateway->process(200.00, []);

        $this->assertTrue($result->success);
        $this->assertStringStartsWith('STR-', $result->transactionId);
        $this->assertSame('succeeded', $result->gatewayResponse['status']);
        $this->assertSame(20000.0, $result->gatewayResponse['amount']); // Stripe uses cents
    }

    public function test_simulates_payment_failure(): void
    {
        $result = $this->gateway->process(200.00, ['simulate_failure' => true]);

        $this->assertFalse($result->success);
        $this->assertStringContainsString('insufficient funds', $result->message);
    }
}
