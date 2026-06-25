<?php

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\Payment;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    private array $validOrderPayload;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validOrderPayload = [
            'notes' => 'Please deliver by 5pm',
            'items' => [
                ['product_name' => 'Laptop', 'quantity' => 1, 'price' => 999.99],
                ['product_name' => 'Mouse', 'quantity' => 2, 'price' => 25.00],
            ],
        ];
    }

    public function test_user_can_create_order(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $response = $this->postJson('/api/orders', $this->validOrderPayload, $headers);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id', 'status', 'total', 'notes',
                    'items' => [['id', 'product_name', 'quantity', 'price', 'subtotal']],
                ],
            ])
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total', 1049.99);

        $this->assertDatabaseHas('orders', ['total' => 1049.99, 'status' => 'pending']);
        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_order_total_is_calculated_correctly(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $response = $this->postJson('/api/orders', [
            'items' => [
                ['product_name' => 'Item A', 'quantity' => 3, 'price' => 10.00],
                ['product_name' => 'Item B', 'quantity' => 2, 'price' => 15.50],
            ],
        ], $headers);

        $response->assertStatus(201)
            ->assertJsonPath('data.total', 61);
    }

    public function test_create_order_validates_required_fields(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $response = $this->postJson('/api/orders', [], $headers);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['items']]);
    }

    public function test_create_order_validates_items_structure(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $response = $this->postJson('/api/orders', [
            'items' => [['product_name' => 'Laptop']], // missing quantity and price
        ], $headers);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors']);
    }

    public function test_user_can_list_own_orders(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        Order::factory()->count(3)->for($user)->create();

        // Another user's orders should not appear
        Order::factory()->count(2)->create();

        $response = $this->getJson('/api/orders', $headers);

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data', 'meta', 'links']);
    }

    public function test_user_can_filter_orders_by_status(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        Order::factory()->count(2)->for($user)->confirmed()->create();
        Order::factory()->count(1)->for($user)->pending()->create();

        $response = $this->getJson('/api/orders?status=confirmed', $headers);

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_user_can_view_single_order(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->create();

        $response = $this->getJson("/api/orders/{$order->id}", $headers);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $order->id);
    }

    public function test_user_cannot_view_another_users_order(): void
    {
        ['headers' => $headers] = $this->actingAsUser();
        $otherOrder = Order::factory()->create(); // different user

        $response = $this->getJson("/api/orders/{$otherOrder->id}", $headers);

        $response->assertStatus(403);
    }

    public function test_user_can_update_order_status(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->pending()->create();

        $response = $this->putJson("/api/orders/{$order->id}", ['status' => 'confirmed'], $headers);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'confirmed']);
    }

    public function test_user_can_update_order_items(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->pending()->create();
        $order->items()->create(['product_name' => 'Old Item', 'quantity' => 1, 'price' => 10, 'subtotal' => 10]);

        $response = $this->putJson("/api/orders/{$order->id}", [
            'items' => [
                ['product_name' => 'New Item', 'quantity' => 2, 'price' => 25.00],
            ],
        ], $headers);

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 50);

        $this->assertDatabaseMissing('order_items', ['product_name' => 'Old Item']);
        $this->assertDatabaseHas('order_items', ['product_name' => 'New Item']);
    }

    public function test_user_can_delete_order_without_payments(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->create();

        $response = $this->deleteJson("/api/orders/{$order->id}", [], $headers);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Order deleted successfully.']);

        $this->assertSoftDeleted('orders', ['id' => $order->id]);
    }

    public function test_user_cannot_delete_order_with_payments(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $order = Order::factory()->for($user)->confirmed()->create();
        Payment::factory()->for($order)->successful()->create();

        $response = $this->deleteJson("/api/orders/{$order->id}", [], $headers);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonPath('message', 'Cannot delete order with associated payments.');
    }

    public function test_returns_404_for_nonexistent_order(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $this->getJson('/api/orders/99999', $headers)->assertStatus(404);
    }
}
