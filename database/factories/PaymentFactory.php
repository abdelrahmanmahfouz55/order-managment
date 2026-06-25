<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_id' => 'PAY-' . strtoupper(Str::random(12)),
            'order_id' => Order::factory()->confirmed(),
            'status' => $this->faker->randomElement(['pending', 'successful', 'failed']),
            'payment_method' => $this->faker->randomElement(['credit_card', 'paypal', 'stripe']),
            'amount' => $this->faker->randomFloat(2, 10, 500),
            'gateway_response' => ['simulated' => true],
            'transaction_id' => 'TXN-' . strtoupper(Str::random(16)),
        ];
    }

    public function successful(): static
    {
        return $this->state(fn () => ['status' => 'successful']);
    }

    public function failed(): static
    {
        return $this->state(fn () => ['status' => 'failed']);
    }
}
