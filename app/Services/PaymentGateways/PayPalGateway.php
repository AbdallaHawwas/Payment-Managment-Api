<?php

namespace App\Services\PaymentGateways;

use App\Models\Payment;

/**
 * Class PayPalGateway
 *
 * Simulates PayPal payment processing.
 * In production, this would integrate with PayPal's API.
 *
 * @package App\Services\PaymentGateways
 */
class PayPalGateway extends AbstractPaymentGateway
{
    /**
     * Get the gateway name.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'paypal';
    }

    /**
     * Process a PayPal payment.
     *
     * @param Payment $payment
     * @param array $paymentDetails
     * @return PaymentResult
     */
    public function processPayment(Payment $payment, array $paymentDetails): PaymentResult
    {
        $this->logPaymentEvent('Processing PayPal Payment', $payment, $paymentDetails);

        // Validate payment details
        $validationErrors = $this->validatePaymentDetails($paymentDetails);
        if (!empty($validationErrors)) {
            return PaymentResult::failure(
                'Validation failed: ' . implode(', ', $validationErrors),
                ['validation_errors' => $validationErrors]
            );
        }

        $transactionId = $this->generateTransactionId();
        $paypalEmail = $paymentDetails['paypal_email'] ?? '';

        // Simulate failure for specific test emails
        if (str_contains($paypalEmail, 'fail@')) {
            return PaymentResult::failure(
                'PayPal payment failed: Account not verified',
                [
                    'error_code' => 'ACCOUNT_NOT_VERIFIED',
                    'paypal_email' => $paypalEmail,
                ]
            );
        }

        // Simulate pending for specific test emails
        if (str_contains($paypalEmail, 'pending@')) {
            return PaymentResult::pending(
                $transactionId,
                'PayPal payment pending approval',
                [
                    'paypal_email' => $paypalEmail,
                    'requires_approval' => true,
                ]
            );
        }

        // Successful payment
        return PaymentResult::success(
            $transactionId,
            'PayPal payment processed successfully',
            [
                'paypal_email' => $paypalEmail,
                'payer_id' => 'PAYER_' . strtoupper(substr(md5($paypalEmail), 0, 8)),
            ]
        );
    }

    /**
     * Validate PayPal payment details.
     *
     * @param array $paymentDetails
     * @return array
     */
    public function validatePaymentDetails(array $paymentDetails): array
    {
        $errors = [];

        if (empty($paymentDetails['paypal_email'])) {
            $errors[] = 'PayPal email is required';
        } elseif (!filter_var($paymentDetails['paypal_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid PayPal email address';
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
        // In production, check if PayPal API credentials are configured
        $clientId = config('services.paypal.client_id');
        $clientSecret = config('services.paypal.client_secret');

        // For development/testing, always return true
        return true;
    }
}

