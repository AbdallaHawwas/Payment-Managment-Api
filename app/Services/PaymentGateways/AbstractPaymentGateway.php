<?php

namespace App\Services\PaymentGateways;

use App\Models\Payment;

/**
 * Class AbstractPaymentGateway
 *
 * Abstract base class for payment gateways with common functionality.
 *
 * @package App\Services\PaymentGateways
 */
abstract class AbstractPaymentGateway implements PaymentGatewayInterface
{
    /**
     * Gateway configuration.
     *
     * @var array
     */
    protected array $config;

    /**
     * AbstractPaymentGateway constructor.
     *
     * @param array $config
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Get a configuration value.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    protected function getConfig(string $key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    /**
     * Generate a unique transaction ID.
     *
     * @return string
     */
    protected function generateTransactionId(): string
    {
        return strtoupper($this->getName()) . '_' . uniqid() . '_' . time();
    }

    /**
     * Log a payment event.
     *
     * @param string $event
     * @param Payment $payment
     * @param array $data
     * @return void
     */
    protected function logPaymentEvent(string $event, Payment $payment, array $data = []): void
    {
        \Log::info("Payment Gateway [{$this->getName()}] - {$event}", [
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'amount' => $payment->amount,
            'data' => $data,
        ]);
    }

    /**
     * Default implementation for refund (can be overridden).
     *
     * @param Payment $payment
     * @param float|null $amount
     * @return PaymentResult
     */
    public function refundPayment(Payment $payment, ?float $amount = null): PaymentResult
    {
        $refundAmount = $amount ?? $payment->amount;
        
        $this->logPaymentEvent('Refund Initiated', $payment, ['refund_amount' => $refundAmount]);

        // Default simulation - override in actual gateway implementations
        return PaymentResult::success(
            $this->generateTransactionId(),
            "Refund of {$refundAmount} processed successfully",
            ['refund_amount' => $refundAmount]
        );
    }
}

