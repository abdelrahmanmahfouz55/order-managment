<?php

namespace Tests\Unit\Gateways;

use App\Gateways\PayPalGateway;
use PHPUnit\Framework\TestCase;

class PayPalGatewayTest extends TestCase
{
    private PayPalGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new PayPalGateway('client_id', 'client_secret');
    }

    public function test_returns_correct_name(): void
    {
        $this->assertSame('paypal', $this->gateway->getName());
    }

    public function test_processes_payment_successfully(): void
    {
        $result = $this->gateway->process(149.99, ['payer_email' => 'buyer@example.com']);

        $this->assertTrue($result->success);
        $this->assertStringStartsWith('PP-', $result->transactionId);
        $this->assertSame('COMPLETED', $result->gatewayResponse['status']);
        $this->assertSame('buyer@example.com', $result->gatewayResponse['payer_email']);
    }

    public function test_simulates_payment_failure(): void
    {
        $result = $this->gateway->process(149.99, ['simulate_failure' => true]);

        $this->assertFalse($result->success);
        $this->assertEmpty($result->transactionId);
    }
}
