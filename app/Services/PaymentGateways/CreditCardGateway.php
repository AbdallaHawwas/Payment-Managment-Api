<?php

namespace App\Services\PaymentGateways;

use App\Models\Payment;

/**
 * Class CreditCardGateway
 *
 * Simulates credit card payment processing.
 * In production, this would integrate with a real payment processor.
 *
 * @package App\Services\PaymentGateways
 */
class CreditCardGateway extends AbstractPaymentGateway
{
    /**
     * Get the gateway name.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'credit_card';
    }

    /**
     * Process a credit card payment.
     *
     * @param Payment $payment
     * @param array $paymentDetails
     * @return PaymentResult
     */
    public function processPayment(Payment $payment, array $paymentDetails): PaymentResult
    {
        $this->logPaymentEvent('Processing Credit Card Payment', $payment, $paymentDetails);

        // Validate payment details
        $validationErrors = $this->validatePaymentDetails($paymentDetails);
        if (!empty($validationErrors)) {
            return PaymentResult::failure(
                'Validation failed: ' . implode(', ', $validationErrors),
                ['validation_errors' => $validationErrors]
            );
        }

        // Simulate payment processing
        // In production, this would call the actual payment processor API
        $transactionId = $this->generateTransactionId();
        
        // Simulate success/failure based on card number (for testing)
        $cardNumber = $paymentDetails['card_number'] ?? '';
        $lastFourDigits = substr($cardNumber, -4);

        // Cards ending in 0000 simulate failure
        if ($lastFourDigits === '0000') {
            return PaymentResult::failure(
                'Card declined',
                [
                    'error_code' => 'CARD_DECLINED',
                    'card_last_four' => $lastFourDigits,
                ]
            );
        }

        // Cards ending in 1111 simulate pending
        if ($lastFourDigits === '1111') {
            return PaymentResult::pending(
                $transactionId,
                'Payment is being processed',
                [
                    'card_last_four' => $lastFourDigits,
                    'requires_verification' => true,
                ]
            );
        }

        // All other cards succeed
        return PaymentResult::success(
            $transactionId,
            'Credit card payment processed successfully',
            [
                'card_last_four' => $lastFourDigits,
                'card_brand' => $this->detectCardBrand($cardNumber),
                'authorization_code' => strtoupper(substr(md5($transactionId), 0, 6)),
            ]
        );
    }

    /**
     * Validate credit card payment details.
     *
     * @param array $paymentDetails
     * @return array
     */
    public function validatePaymentDetails(array $paymentDetails): array
    {
        $errors = [];

        if (empty($paymentDetails['card_number'])) {
            $errors[] = 'Card number is required';
        } elseif (!$this->isValidCardNumber($paymentDetails['card_number'])) {
            $errors[] = 'Invalid card number';
        }

        if (empty($paymentDetails['expiry_month']) || empty($paymentDetails['expiry_year'])) {
            $errors[] = 'Expiry date is required';
        } elseif (!$this->isValidExpiry($paymentDetails['expiry_month'], $paymentDetails['expiry_year'])) {
            $errors[] = 'Card has expired';
        }

        if (empty($paymentDetails['cvv'])) {
            $errors[] = 'CVV is required';
        } elseif (!preg_match('/^\d{3,4}$/', $paymentDetails['cvv'])) {
            $errors[] = 'Invalid CVV';
        }

        if (empty($paymentDetails['card_holder_name'])) {
            $errors[] = 'Card holder name is required';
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
        // In production, check if API credentials are configured
        return true;
    }

    /**
     * Validate card number using Luhn algorithm.
     *
     * @param string $cardNumber
     * @return bool
     */
    private function isValidCardNumber(string $cardNumber): bool
    {
        $cardNumber = preg_replace('/\D/', '', $cardNumber);
        
        if (strlen($cardNumber) < 13 || strlen($cardNumber) > 19) {
            return false;
        }

        // Luhn algorithm
        $sum = 0;
        $length = strlen($cardNumber);
        $parity = $length % 2;

        for ($i = 0; $i < $length; $i++) {
            $digit = (int) $cardNumber[$i];
            if ($i % 2 === $parity) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
        }

        return $sum % 10 === 0;
    }

    /**
     * Check if the card expiry date is valid.
     *
     * @param int|string $month
     * @param int|string $year
     * @return bool
     */
    private function isValidExpiry($month, $year): bool
    {
        $month = (int) $month;
        $year = (int) $year;

        // Convert 2-digit year to 4-digit
        if ($year < 100) {
            $year += 2000;
        }

        if ($month < 1 || $month > 12) {
            return false;
        }

        $expiryDate = \Carbon\Carbon::createFromDate($year, $month, 1)->endOfMonth();
        
        return $expiryDate->isFuture();
    }

    /**
     * Detect the card brand from the card number.
     *
     * @param string $cardNumber
     * @return string
     */
    private function detectCardBrand(string $cardNumber): string
    {
        $cardNumber = preg_replace('/\D/', '', $cardNumber);
        
        $patterns = [
            'visa' => '/^4/',
            'mastercard' => '/^5[1-5]/',
            'amex' => '/^3[47]/',
            'discover' => '/^6(?:011|5)/',
        ];

        foreach ($patterns as $brand => $pattern) {
            if (preg_match($pattern, $cardNumber)) {
                return $brand;
            }
        }

        return 'unknown';
    }
}

