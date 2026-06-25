<?php

namespace Tests\Unit\Gateways;

use App\Gateways\CreditCardGateway;
use PHPUnit\Framework\TestCase;

class CreditCardGatewayTest extends TestCase
{
    private CreditCardGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new CreditCardGateway('test_key', 'test_secret');
    }

    public function test_returns_correct_name(): void
    {
        $this->assertSame('credit_card', $this->gateway->getName());
    }

    public function test_processes_payment_successfully(): void
    {
        $result = $this->gateway->process(99.99, ['card_last_four' => '4242']);

        $this->assertTrue($result->success);
        $this->assertNotEmpty($result->transactionId);
        $this->assertStringStartsWith('CC-', $result->transactionId);
        $this->assertArrayHasKey('gateway', $result->gatewayResponse);
        $this->assertSame('credit_card', $result->gatewayResponse['gateway']);
        $this->assertSame(99.99, $result->gatewayResponse['amount']);
    }

    public function test_simulates_payment_failure(): void
    {
        $result = $this->gateway->process(99.99, ['simulate_failure' => true]);

        $this->assertFalse($result->success);
        $this->assertEmpty($result->transactionId);
        $this->assertStringContainsString('declined', $result->message);
    }

    public function test_includes_card_last_four_in_response(): void
    {
        $result = $this->gateway->process(50.00, ['card_last_four' => '1234']);

        $this->assertSame('1234', $result->gatewayResponse['last_four']);
    }
}
