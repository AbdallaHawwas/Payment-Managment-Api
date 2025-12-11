<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->token = auth()->login($this->user);
    }

    /**
     * Test creating an order.
     */
    public function test_user_can_create_order(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/orders', [
                'items' => [
                    [
                        'product_name' => 'Product 1',
                        'quantity' => 2,
                        'price' => 25.00,
                    ],
                    [
                        'product_name' => 'Product 2',
                        'quantity' => 1,
                        'price' => 50.00,
                    ],
                ],
                'notes' => 'Test order',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'status',
                    'total_amount',
                    'items',
                ],
            ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $this->user->id,
            'status' => Order::STATUS_PENDING,
            'total_amount' => 100.00, // (2 * 25) + (1 * 50)
        ]);
    }

    /**
     * Test order creation requires items.
     */
    public function test_order_creation_requires_items(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/orders', [
                'notes' => 'Test order',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    /**
     * Test listing orders.
     */
    public function test_user_can_list_orders(): void
    {
        // Create some orders
        $order1 = Order::factory()->create(['user_id' => $this->user->id]);
        $order2 = Order::factory()->create(['user_id' => $this->user->id]);
        
        // Create order for another user (should not be visible)
        $otherUser = User::factory()->create();
        Order::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/orders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);

        $this->assertEquals(2, $response->json('meta.total'));
    }

    /**
     * Test filtering orders by status.
     */
    public function test_user_can_filter_orders_by_status(): void
    {
        Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_PENDING,
        ]);
        Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/orders?status=confirmed');

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('meta.total'));
    }

    /**
     * Test viewing a single order.
     */
    public function test_user_can_view_order(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/orders/' . $order->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $order->id,
                ],
            ]);
    }

    /**
     * Test user cannot view another user's order.
     */
    public function test_user_cannot_view_other_users_order(): void
    {
        $otherUser = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/orders/' . $order->id);

        $response->assertStatus(404);
    }

    /**
     * Test updating an order.
     */
    public function test_user_can_update_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/v1/orders/' . $order->id, [
                'notes' => 'Updated notes',
                'items' => [
                    [
                        'product_name' => 'New Product',
                        'quantity' => 3,
                        'price' => 30.00,
                    ],
                ],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'notes' => 'Updated notes',
                    'total_amount' => '90.00',
                ],
            ]);
    }

    /**
     * Test confirming an order.
     */
    public function test_user_can_confirm_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/orders/' . $order->id . '/confirm');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => Order::STATUS_CONFIRMED,
                ],
            ]);
    }

    /**
     * Test cancelling an order.
     */
    public function test_user_can_cancel_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/orders/' . $order->id . '/cancel');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => Order::STATUS_CANCELLED,
                ],
            ]);
    }

    /**
     * Test deleting an order.
     */
    public function test_user_can_delete_order_without_payments(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/v1/orders/' . $order->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Order deleted successfully',
            ]);

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    /**
     * Test cannot delete order with payments.
     */
    public function test_user_cannot_delete_order_with_payments(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        Payment::factory()->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/v1/orders/' . $order->id);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Cannot delete order with associated payments',
            ]);
    }
}

