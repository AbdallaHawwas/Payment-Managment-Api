<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $paymentMethod = $this->faker->randomElement(Payment::getAvailableMethods());

        return [
            'order_id' => Order::factory(),
            'amount' => $this->faker->randomFloat(2, 10, 1000),
            'status' => $this->faker->randomElement([
                Payment::STATUS_PENDING,
                Payment::STATUS_SUCCESSFUL,
                Payment::STATUS_FAILED,
            ]),
            'payment_method' => $paymentMethod,
            'transaction_id' => strtoupper($paymentMethod) . '_' . $this->faker->uuid(),
            'gateway_response' => [
                'message' => 'Test payment',
                'timestamp' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Indicate that the payment is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    /**
     * Indicate that the payment is successful.
     */
    public function successful(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Payment::STATUS_SUCCESSFUL,
        ]);
    }

    /**
     * Indicate that the payment has failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Payment::STATUS_FAILED,
        ]);
    }

    /**
     * Set the payment method to credit card.
     */
    public function creditCard(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => Payment::METHOD_CREDIT_CARD,
        ]);
    }

    /**
     * Set the payment method to PayPal.
     */
    public function paypal(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => Payment::METHOD_PAYPAL,
        ]);
    }

    /**
     * Set the payment method to Stripe.
     */
    public function stripe(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => Payment::METHOD_STRIPE,
        ]);
    }

    /**
     * Set the payment method to bank transfer.
     */
    public function bankTransfer(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
        ]);
    }
}

