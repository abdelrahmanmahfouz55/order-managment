<?php

namespace Tests\Feature\Payments;

use App\Models\Order;
use App\Models\Payment;
use Tests\TestCase;

class PaymentProcessingTest extends TestCase
{
    public function test_can_process_payment_for_confirmed_order(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create(['total' => 99.99]);

        $response = $this->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'gateway_data' => ['card_last_four' => '4242'],
        ], $headers);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'successful')
            ->assertJsonPath('data.payment_method', 'credit_card')
            ->assertJsonPath('data.amount', 99.99)
            ->assertJsonStructure([
                'data' => ['id', 'payment_id', 'order_id', 'status', 'transaction_id', 'gateway_response'],
            ]);

        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'successful']);
    }

    public function test_cannot_process_payment_for_pending_order(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->pending()->create();

        $response = $this->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
        ], $headers);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonFragment(['message' => 'Payments can only be processed for confirmed orders. Current status: pending']);
    }

    public function test_cannot_process_payment_for_cancelled_order(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->cancelled()->create();

        $response = $this->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'paypal',
        ], $headers);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_returns_error_for_unsupported_payment_method(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create();

        $response = $this->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'bitcoin',
        ], $headers);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonFragment(['message' => 'Payment gateway [bitcoin] is not supported.']);
    }

    public function test_simulates_failed_payment(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create();

        $response = $this->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'gateway_data' => ['simulate_failure' => true],
        ], $headers);

        $response->assertJsonPath('data.status', 'failed');
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'failed']);
    }

    public function test_can_process_paypal_payment(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create();

        $response = $this->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'paypal',
            'gateway_data' => ['payer_email' => 'buyer@test.com'],
        ], $headers);

        $response->assertStatus(201)
            ->assertJsonPath('data.payment_method', 'paypal')
            ->assertJsonPath('data.status', 'successful');
    }

    public function test_can_process_stripe_payment(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create();

        $response = $this->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'stripe',
        ], $headers);

        $response->assertStatus(201)
            ->assertJsonPath('data.payment_method', 'stripe')
            ->assertJsonPath('data.status', 'successful');
    }

    public function test_user_cannot_pay_for_another_users_order(): void
    {
        ['headers' => $headers] = $this->actingAsUser();
        $otherOrder = Order::factory()->confirmed()->create();

        $response = $this->postJson('/api/payments', [
            'order_id' => $otherOrder->id,
            'payment_method' => 'credit_card',
        ], $headers);

        $response->assertStatus(403);
    }

    public function test_payment_requires_valid_order_id(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $response = $this->postJson('/api/payments', [
            'order_id' => 99999,
            'payment_method' => 'credit_card',
        ], $headers);

        $response->assertStatus(422)
            ->assertJsonPath('errors.order_id.0', 'The specified order does not exist.');
    }

    public function test_payment_id_is_auto_generated(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create();

        $response = $this->postJson('/api/payments', [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
        ], $headers);

        $response->assertStatus(201);
        $paymentId = $response->json('data.payment_id');
        $this->assertStringStartsWith('PAY-', $paymentId);
    }

    public function test_user_can_list_all_payments(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create();
        Payment::factory()->count(3)->for($order)->create();

        // Another user's payments should not appear
        Payment::factory()->count(2)->create();

        $response = $this->getJson('/api/payments', $headers);

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_user_can_view_payment_details(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create();
        $payment = Payment::factory()->for($order)->successful()->create();

        $response = $this->getJson("/api/payments/{$payment->id}", $headers);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $payment->id)
            ->assertJsonPath('data.status', 'successful');
    }

    public function test_user_can_view_payments_for_specific_order(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create();
        Payment::factory()->count(2)->for($order)->create();

        $response = $this->getJson("/api/orders/{$order->id}/payments", $headers);

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_can_list_available_payment_gateways(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $response = $this->getJson('/api/payments/gateways', $headers);

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['available_gateways']])
            ->assertJsonFragment(['available_gateways' => ['credit_card', 'paypal', 'stripe']]);
    }
}
