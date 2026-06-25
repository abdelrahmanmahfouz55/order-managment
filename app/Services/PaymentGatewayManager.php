<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use InvalidArgumentException;

/**
 * Registry for payment gateways.
 *
 * To add a new gateway:
 *  1. Create a class implementing PaymentGatewayInterface in app/Gateways/.
 *  2. Register it in PaymentServiceProvider::register() by calling
 *     $manager->register('your_method', new YourGateway(...)).
 *  3. That's it — no other changes needed.
 */
class PaymentGatewayManager
{
    /** @var array<string, PaymentGatewayInterface> */
    private array $gateways = [];

    public function register(string $method, PaymentGatewayInterface $gateway): void
    {
        $this->gateways[$method] = $gateway;
    }

    public function gateway(string $method): PaymentGatewayInterface
    {
        if (!isset($this->gateways[$method])) {
            throw new InvalidArgumentException("Payment gateway [{$method}] is not supported.");
        }

        return $this->gateways[$method];
    }

    /** @return array<string> */
    public function available(): array
    {
        return array_keys($this->gateways);
    }
}
