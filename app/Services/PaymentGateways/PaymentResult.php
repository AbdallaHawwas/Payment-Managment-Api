<?php

namespace App\Services\PaymentGateways;

/**
 * Class PaymentResult
 *
 * Represents the result of a payment gateway operation.
 *
 * @package App\Services\PaymentGateways
 */
class PaymentResult
{
    private bool $success;
    private ?string $transactionId;
    private ?string $message;
    private array $gatewayResponse;
    private string $status;

    /**
     * PaymentResult constructor.
     *
     * @param bool $success
     * @param string|null $transactionId
     * @param string|null $message
     * @param array $gatewayResponse
     * @param string $status
     */
    public function __construct(
        bool $success,
        ?string $transactionId = null,
        ?string $message = null,
        array $gatewayResponse = [],
        string $status = 'pending'
    ) {
        $this->success = $success;
        $this->transactionId = $transactionId;
        $this->message = $message;
        $this->gatewayResponse = $gatewayResponse;
        $this->status = $status;
    }

    /**
     * Create a successful payment result.
     *
     * @param string $transactionId
     * @param string|null $message
     * @param array $gatewayResponse
     * @return self
     */
    public static function success(
        string $transactionId,
        ?string $message = null,
        array $gatewayResponse = []
    ): self {
        return new self(true, $transactionId, $message ?? 'Payment processed successfully', $gatewayResponse, 'successful');
    }

    /**
     * Create a failed payment result.
     *
     * @param string $message
     * @param array $gatewayResponse
     * @return self
     */
    public static function failure(string $message, array $gatewayResponse = []): self
    {
        return new self(false, null, $message, $gatewayResponse, 'failed');
    }

    /**
     * Create a pending payment result.
     *
     * @param string $transactionId
     * @param string|null $message
     * @param array $gatewayResponse
     * @return self
     */
    public static function pending(
        string $transactionId,
        ?string $message = null,
        array $gatewayResponse = []
    ): self {
        return new self(true, $transactionId, $message ?? 'Payment is pending', $gatewayResponse, 'pending');
    }

    /**
     * Check if the payment was successful.
     *
     * @return bool
     */
    public function isSuccessful(): bool
    {
        return $this->success;
    }

    /**
     * Get the transaction ID.
     *
     * @return string|null
     */
    public function getTransactionId(): ?string
    {
        return $this->transactionId;
    }

    /**
     * Get the result message.
     *
     * @return string|null
     */
    public function getMessage(): ?string
    {
        return $this->message;
    }

    /**
     * Get the raw gateway response.
     *
     * @return array
     */
    public function getGatewayResponse(): array
    {
        return $this->gatewayResponse;
    }

    /**
     * Get the payment status.
     *
     * @return string
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Convert the result to an array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'transaction_id' => $this->transactionId,
            'message' => $this->message,
            'status' => $this->status,
            'gateway_response' => $this->gatewayResponse,
        ];
    }
}

