<?php

namespace App\Services\PaymentGateways;

use App\Models\Payment;

/**
 * Interface PaymentGatewayInterface
 *
 * This interface defines the contract that all payment gateways must implement.
 * To add a new payment gateway:
 *
 * 1. Create a new class that implements this interface
 * 2. Implement all required methods
 * 3. Register the gateway in the PaymentGatewayFactory
 *
 * @package App\Services\PaymentGateways
 */
interface PaymentGatewayInterface
{
    /**
     * Get the unique identifier for this gateway.
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Process a payment through this gateway.
     *
     * @param Payment $payment The payment model to process
     * @param array $paymentDetails Additional payment details (card info, etc.)
     * @return PaymentResult The result of the payment attempt
     */
    public function processPayment(Payment $payment, array $paymentDetails): PaymentResult;

    /**
     * Refund a payment through this gateway.
     *
     * @param Payment $payment The payment to refund
     * @param float|null $amount Optional partial refund amount
     * @return PaymentResult The result of the refund attempt
     */
    public function refundPayment(Payment $payment, ?float $amount = null): PaymentResult;

    /**
     * Validate the payment details before processing.
     *
     * @param array $paymentDetails The payment details to validate
     * @return array Array of validation errors (empty if valid)
     */
    public function validatePaymentDetails(array $paymentDetails): array;

    /**
     * Check if the gateway is available/configured.
     *
     * @return bool
     */
    public function isAvailable(): bool;
}

