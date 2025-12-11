<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\ProcessPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * The payment service instance.
     *
     * @var PaymentService
     */
    protected PaymentService $paymentService;

    /**
     * Create a new controller instance.
     *
     * @param PaymentService $paymentService
     */
    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Display a listing of payments.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [];

        if ($request->has('status') && in_array($request->status, [
            Payment::STATUS_PENDING,
            Payment::STATUS_SUCCESSFUL,
            Payment::STATUS_FAILED,
        ])) {
            $filters['status'] = $request->status;
        }

        if ($request->has('payment_method')) {
            $filters['payment_method'] = $request->payment_method;
        }

        if ($request->has('order_id')) {
            // Verify the order belongs to the user
            $order = Order::where('id', $request->order_id)
                ->where('user_id', auth()->id())
                ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found',
                ], 404);
            }

            $filters['order_id'] = $request->order_id;
        }

        if ($request->has('from_date')) {
            $filters['from_date'] = $request->from_date;
        }

        if ($request->has('to_date')) {
            $filters['to_date'] = $request->to_date;
        }

        // Get payments only for the authenticated user's orders
        $query = Payment::whereHas('order', function ($q) {
            $q->where('user_id', auth()->id());
        })->with('order');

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

        $perPage = min($request->get('per_page', 15), 100);
        $payments = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => PaymentResource::collection($payments),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    /**
     * Process a payment for an order.
     *
     * @param ProcessPaymentRequest $request
     * @return JsonResponse
     */
    public function process(ProcessPaymentRequest $request): JsonResponse
    {
        $order = Order::where('id', $request->order_id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        // Check if the order can accept payments
        if (!$order->canAcceptPayment()) {
            return response()->json([
                'success' => false,
                'message' => 'Payments can only be processed for confirmed orders. Current status: ' . $order->status,
            ], 422);
        }

        try {
            $payment = $this->paymentService->processPayment(
                $order,
                $request->payment_method,
                $request->getPaymentDetails()
            );

            $statusCode = $payment->isSuccessful() ? 200 : ($payment->isPending() ? 202 : 422);
            $message = $payment->isSuccessful() 
                ? 'Payment processed successfully' 
                : ($payment->isPending() ? 'Payment is being processed' : 'Payment failed');

            return response()->json([
                'success' => $payment->isSuccessful() || $payment->isPending(),
                'message' => $message,
                'data' => new PaymentResource($payment->load('order')),
            ], $statusCode);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing the payment',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Display the specified payment.
     *
     * @param Payment $payment
     * @return JsonResponse
     */
    public function show(Payment $payment): JsonResponse
    {
        // Check if the payment belongs to the authenticated user's order
        if ($payment->order->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found',
            ], 404);
        }

        $payment->load('order');

        return response()->json([
            'success' => true,
            'data' => new PaymentResource($payment),
        ]);
    }

    /**
     * Get payments for a specific order.
     *
     * @param Order $order
     * @return JsonResponse
     */
    public function forOrder(Order $order): JsonResponse
    {
        // Check if the order belongs to the authenticated user
        if ($order->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        $payments = $order->payments()->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => PaymentResource::collection($payments),
        ]);
    }

    /**
     * Get available payment methods.
     *
     * @return JsonResponse
     */
    public function methods(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'available_methods' => PaymentGatewayFactory::getAvailableGateways(),
                'configured_methods' => PaymentGatewayFactory::getConfiguredGateways(),
            ],
        ]);
    }
}

