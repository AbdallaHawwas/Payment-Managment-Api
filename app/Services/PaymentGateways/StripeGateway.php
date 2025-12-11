<?php

namespace App\Services\PaymentGateways;

use App\Models\Payment;

/**
 * Class StripeGateway
 *
 * Simulates Stripe payment processing.
 * In production, this would integrate with Stripe's API.
 *
 * @package App\Services\PaymentGateways
 */
class StripeGateway extends AbstractPaymentGateway
{
    /**
     * Get the gateway name.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'stripe';
    }

    /**
     * Process a Stripe payment.
     *
     * @param Payment $payment
     * @param array $paymentDetails
     * @return PaymentResult
     */
    public function processPayment(Payment $payment, array $paymentDetails): PaymentResult
    {
        $this->logPaymentEvent('Processing Stripe Payment', $payment, $paymentDetails);

        // Validate payment details
        $validationErrors = $this->validatePaymentDetails($paymentDetails);
        if (!empty($validationErrors)) {
            return PaymentResult::failure(
                'Validation failed: ' . implode(', ', $validationErrors),
                ['validation_errors' => $validationErrors]
            );
        }

        $transactionId = $this->generateTransactionId();
        $stripeToken = $paymentDetails['stripe_token'] ?? '';

        // Simulate failure for specific test tokens
        if (str_starts_with($stripeToken, 'tok_fail')) {
            return PaymentResult::failure(
                'Stripe payment failed: Card declined',
                [
                    'error_code' => 'card_declined',
                    'decline_code' => 'generic_decline',
                ]
            );
        }

        // Simulate 3D Secure required
        if (str_starts_with($stripeToken, 'tok_3ds')) {
            return PaymentResult::pending(
                $transactionId,
                'Payment requires 3D Secure authentication',
                [
                    'requires_action' => true,
                    'payment_intent_client_secret' => 'pi_' . substr(md5($transactionId), 0, 24) . '_secret',
                ]
            );
        }

        // Successful payment
        return PaymentResult::success(
            $transactionId,
            'Stripe payment processed successfully',
            [
                'stripe_charge_id' => 'ch_' . substr(md5($transactionId), 0, 24),
                'stripe_payment_intent' => 'pi_' . substr(md5($transactionId . '_intent'), 0, 24),
                'receipt_url' => 'https://pay.stripe.com/receipts/' . substr(md5($transactionId), 0, 16),
            ]
        );
    }

    /**
     * Validate Stripe payment details.
     *
     * @param array $paymentDetails
     * @return array
     */
    public function validatePaymentDetails(array $paymentDetails): array
    {
        $errors = [];

        if (empty($paymentDetails['stripe_token'])) {
            $errors[] = 'Stripe token is required';
        } elseif (!str_starts_with($paymentDetails['stripe_token'], 'tok_')) {
            $errors[] = 'Invalid Stripe token format';
        }

        return $errors;
    }

    /**
     * Check if the gateway is available.
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        // In production, check if Stripe API key is configured
        $apiKey = config('services.stripe.secret');

        // For development/testing, always return true
        return true;
    }
}

