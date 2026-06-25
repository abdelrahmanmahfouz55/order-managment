<?php

namespace Tests\Unit\Services;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\PaymentResult;
use App\Services\PaymentGatewayManager;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PaymentGatewayManagerTest extends TestCase
{
    private PaymentGatewayManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new PaymentGatewayManager();
    }

    public function test_registers_and_retrieves_gateway(): void
    {
        $gateway = $this->createMockGateway('test_gateway');
        $this->manager->register('test_gateway', $gateway);

        $this->assertSame($gateway, $this->manager->gateway('test_gateway'));
    }

    public function test_throws_exception_for_unknown_gateway(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Payment gateway [unknown] is not supported.');

        $this->manager->gateway('unknown');
    }

    public function test_returns_list_of_available_gateways(): void
    {
        $this->manager->register('credit_card', $this->createMockGateway('credit_card'));
        $this->manager->register('paypal', $this->createMockGateway('paypal'));

        $available = $this->manager->available();

        $this->assertCount(2, $available);
        $this->assertContains('credit_card', $available);
        $this->assertContains('paypal', $available);
    }

    public function test_overrides_existing_gateway(): void
    {
        $first = $this->createMockGateway('credit_card');
        $second = $this->createMockGateway('credit_card');

        $this->manager->register('credit_card', $first);
        $this->manager->register('credit_card', $second);

        $this->assertSame($second, $this->manager->gateway('credit_card'));
    }

    private function createMockGateway(string $name): PaymentGatewayInterface
    {
        return new class($name) implements PaymentGatewayInterface {
            public function __construct(private string $name) {}

            public function process(float $amount, array $data): PaymentResult
            {
                return PaymentResult::success('TXN-123');
            }

            public function getName(): string
            {
                return $this->name;
            }
        };
    }
}
