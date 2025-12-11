<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected string $token;
    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->token = auth()->login($this->user);
        $this->order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_CONFIRMED,
            'total_amount' => 100.00,
        ]);
    }

    /**
     * Test processing a credit card payment.
     */
    public function test_can_process_credit_card_payment(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/payments/process', [
                'order_id' => $this->order->id,
                'payment_method' => 'credit_card',
                'card_number' => '4532015112830366', // Valid Visa test card
                'expiry_month' => 12,
                'expiry_year' => date('Y') + 1,
                'cvv' => '123',
                'card_holder_name' => 'John Doe',
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'order_id',
                    'amount',
                    'status',
                    'payment_method',
                    'transaction_id',
                ],
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $this->order->id,
            'payment_method' => 'credit_card',
            'status' => Payment::STATUS_SUCCESSFUL,
        ]);
    }

    /**
     * Test processing a PayPal payment.
     */
    public function test_can_process_paypal_payment(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/payments/process', [
                'order_id' => $this->order->id,
                'payment_method' => 'paypal',
                'paypal_email' => 'customer@example.com',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $this->order->id,
            'payment_method' => 'paypal',
            'status' => Payment::STATUS_SUCCESSFUL,
        ]);
    }

    /**
     * Test processing a Stripe payment.
     */
    public function test_can_process_stripe_payment(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/payments/process', [
                'order_id' => $this->order->id,
                'payment_method' => 'stripe',
                'stripe_token' => 'tok_visa',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $this->order->id,
            'payment_method' => 'stripe',
            'status' => Payment::STATUS_SUCCESSFUL,
        ]);
    }

    /**
     * Test processing a bank transfer payment.
     */
    public function test_can_process_bank_transfer_payment(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/payments/process', [
                'order_id' => $this->order->id,
                'payment_method' => 'bank_transfer',
                'bank_name' => 'Test Bank',
                'account_number' => '1234567890',
                'account_holder_name' => 'John Doe',
            ]);

        $response->assertStatus(202) // Bank transfers are pending
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $this->order->id,
            'payment_method' => 'bank_transfer',
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    /**
     * Test payment fails for non-confirmed orders.
     */
    public function test_payment_fails_for_non_confirmed_orders(): void
    {
        $pendingOrder = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/payments/process', [
                'order_id' => $pendingOrder->id,
                'payment_method' => 'credit_card',
                'card_number' => '4111111111111111',
                'expiry_month' => 12,
                'expiry_year' => date('Y') + 1,
                'cvv' => '123',
                'card_holder_name' => 'John Doe',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test simulated card decline.
     */
    public function test_credit_card_decline_simulation(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/payments/process', [
                'order_id' => $this->order->id,
                'payment_method' => 'credit_card',
                'card_number' => '4111111111110000', // Card ending in 0000 simulates decline
                'expiry_month' => 12,
                'expiry_year' => date('Y') + 1,
                'cvv' => '123',
                'card_holder_name' => 'John Doe',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $this->order->id,
            'status' => Payment::STATUS_FAILED,
        ]);
    }

    /**
     * Test listing payments.
     */
    public function test_can_list_payments(): void
    {
        Payment::factory()->count(3)->create(['order_id' => $this->order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/payments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
                'meta',
            ]);

        $this->assertEquals(3, $response->json('meta.total'));
    }

    /**
     * Test viewing a single payment.
     */
    public function test_can_view_payment(): void
    {
        $payment = Payment::factory()->create(['order_id' => $this->order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/payments/' . $payment->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $payment->id,
                ],
            ]);
    }

    /**
     * Test getting payments for an order.
     */
    public function test_can_get_payments_for_order(): void
    {
        Payment::factory()->count(2)->create(['order_id' => $this->order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/orders/' . $this->order->id . '/payments');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /**
     * Test getting available payment methods.
     */
    public function test_can_get_payment_methods(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/payments/methods');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'available_methods',
                    'configured_methods',
                ],
            ]);
    }

    /**
     * Test payment validation.
     */
    public function test_payment_requires_valid_data(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/payments/process', [
                'order_id' => $this->order->id,
                'payment_method' => 'invalid_method',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payment_method']);
    }
}

