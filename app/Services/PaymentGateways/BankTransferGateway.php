<?php

namespace App\Services\PaymentGateways;

use App\Models\Payment;

/**
 * Class BankTransferGateway
 *
 * Handles bank transfer payments.
 * Bank transfers are typically pending until manually confirmed.
 *
 * @package App\Services\PaymentGateways
 */
class BankTransferGateway extends AbstractPaymentGateway
{
    /**
     * Get the gateway name.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'bank_transfer';
    }

    /**
     * Process a bank transfer payment.
     *
     * @param Payment $payment
     * @param array $paymentDetails
     * @return PaymentResult
     */
    public function processPayment(Payment $payment, array $paymentDetails): PaymentResult
    {
        $this->logPaymentEvent('Processing Bank Transfer Payment', $payment, $paymentDetails);

        // Validate payment details
        $validationErrors = $this->validatePaymentDetails($paymentDetails);
        if (!empty($validationErrors)) {
            return PaymentResult::failure(
                'Validation failed: ' . implode(', ', $validationErrors),
                ['validation_errors' => $validationErrors]
            );
        }

        $transactionId = $this->generateTransactionId();
        $bankName = $paymentDetails['bank_name'] ?? '';
        $accountNumber = $paymentDetails['account_number'] ?? '';

        // Bank transfers are always pending until confirmed
        return PaymentResult::pending(
            $transactionId,
            'Bank transfer initiated. Please complete the transfer to the provided account.',
            [
                'bank_name' => $bankName,
                'account_last_four' => substr($accountNumber, -4),
                'transfer_reference' => $transactionId,
                'recipient_bank' => config('services.bank_transfer.bank_name', 'Sample Bank'),
                'recipient_account' => config('services.bank_transfer.account_number', '1234567890'),
                'recipient_name' => config('services.bank_transfer.account_name', 'Payment Management API'),
                'instructions' => 'Please include the transfer reference in your payment description.',
            ]
        );
    }

    /**
     * Validate bank transfer payment details.
     *
     * @param array $paymentDetails
     * @return array
     */
    public function validatePaymentDetails(array $paymentDetails): array
    {
        $errors = [];

        if (empty($paymentDetails['bank_name'])) {
            $errors[] = 'Bank name is required';
        }

        if (empty($paymentDetails['account_number'])) {
            $errors[] = 'Account number is required';
        } elseif (!preg_match('/^\d{8,20}$/', preg_replace('/\D/', '', $paymentDetails['account_number']))) {
            $errors[] = 'Invalid account number format';
        }

        if (empty($paymentDetails['account_holder_name'])) {
            $errors[] = 'Account holder name is required';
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
        // Bank transfer is always available
        return true;
    }

    /**
     * Confirm a bank transfer payment.
     * This would typically be called by an admin after verifying the transfer.
     *
     * @param Payment $payment
     * @param array $confirmationDetails
     * @return PaymentResult
     */
    public function confirmTransfer(Payment $payment, array $confirmationDetails = []): PaymentResult
    {
        $this->logPaymentEvent('Confirming Bank Transfer', $payment, $confirmationDetails);

        return PaymentResult::success(
            $payment->transaction_id,
            'Bank transfer confirmed successfully',
            [
                'confirmed_at' => now()->toIso8601String(),
                'confirmed_by' => $confirmationDetails['confirmed_by'] ?? 'system',
                'bank_reference' => $confirmationDetails['bank_reference'] ?? null,
            ]
        );
    }
}

