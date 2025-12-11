<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use App\Services\PaymentGateways\PaymentResult;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Class PaymentService
 *
 * Service class for handling payment operations.
 *
 * @package App\Services
 */
class PaymentService
{
    /**
     * Process a payment for an order.
     *
     * @param Order $order
     * @param string $paymentMethod
     * @param array $paymentDetails
     * @return Payment
     * @throws InvalidArgumentException
     */
    public function processPayment(Order $order, string $paymentMethod, array $paymentDetails): Payment
    {
        // Validate that the order can accept payments
        if (!$order->canAcceptPayment()) {
            throw new InvalidArgumentException(
                'Payments can only be processed for confirmed orders. Current status: ' . $order->status
            );
        }

        // Validate payment method
        if (!PaymentGatewayFactory::hasGateway($paymentMethod)) {
            throw new InvalidArgumentException(
                'Invalid payment method: ' . $paymentMethod . '. Available methods: ' . 
                implode(', ', PaymentGatewayFactory::getAvailableGateways())
            );
        }

        return DB::transaction(function () use ($order, $paymentMethod, $paymentDetails) {
            // Create the payment record
            $payment = Payment::create([
                'order_id' => $order->id,
                'amount' => $order->total_amount,
                'status' => Payment::STATUS_PENDING,
                'payment_method' => $paymentMethod,
            ]);

            // Get the gateway and process the payment
            $gateway = PaymentGatewayFactory::create($paymentMethod);
            $result = $gateway->processPayment($payment, $paymentDetails);

            // Update the payment with the result
            $payment->update([
                'status' => $result->getStatus(),
                'transaction_id' => $result->getTransactionId(),
                'gateway_response' => $result->getGatewayResponse(),
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Get payment by ID.
     *
     * @param int $paymentId
     * @return Payment|null
     */
    public function getPayment(int $paymentId): ?Payment
    {
        return Payment::with('order')->find($paymentId);
    }

    /**
     * Get all payments for an order.
     *
     * @param Order $order
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPaymentsForOrder(Order $order)
    {
        return $order->payments()->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get all payments with optional filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAllPayments(array $filters = [], int $perPage = 15)
    {
        $query = Payment::with('order');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (isset($filters['order_id'])) {
            $query->where('order_id', $filters['order_id']);
        }

        if (isset($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Refund a payment.
     *
     * @param Payment $payment
     * @param float|null $amount
     * @return PaymentResult
     * @throws InvalidArgumentException
     */
    public function refundPayment(Payment $payment, ?float $amount = null): PaymentResult
    {
        if (!$payment->isSuccessful()) {
            throw new InvalidArgumentException('Only successful payments can be refunded');
        }

        $gateway = PaymentGatewayFactory::create($payment->payment_method);
        
        return $gateway->refundPayment($payment, $amount);
    }

    /**
     * Get available payment methods.
     *
     * @return array
     */
    public function getAvailablePaymentMethods(): array
    {
        return PaymentGatewayFactory::getConfiguredGateways();
    }
}

