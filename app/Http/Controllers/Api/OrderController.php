<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a listing of the orders.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = auth()->user()->orders()->with('items');

        // Filter by status
        if ($request->has('status') && in_array($request->status, [
            Order::STATUS_PENDING,
            Order::STATUS_CONFIRMED,
            Order::STATUS_CANCELLED,
        ])) {
            $query->where('status', $request->status);
        }

        // Sort
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        
        if (in_array($sortField, ['created_at', 'total_amount', 'status'])) {
            $query->orderBy($sortField, $sortDirection === 'asc' ? 'asc' : 'desc');
        }

        $perPage = min($request->get('per_page', 15), 100);
        $orders = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Store a newly created order.
     *
     * @param CreateOrderRequest $request
     * @return JsonResponse
     */
    public function store(CreateOrderRequest $request): JsonResponse
    {
        $order = DB::transaction(function () use ($request) {
            // Create the order
            $order = Order::create([
                'user_id' => auth()->id(),
                'status' => $request->input('status', Order::STATUS_PENDING),
                'notes' => $request->input('notes'),
                'total_amount' => 0,
            ]);

            // Create order items
            foreach ($request->input('items') as $itemData) {
                $order->items()->create([
                    'product_name' => $itemData['product_name'],
                    'quantity' => $itemData['quantity'],
                    'price' => $itemData['price'],
                    'subtotal' => $itemData['quantity'] * $itemData['price'],
                ]);
            }

            // Refresh to get updated total
            $order->refresh();
            $order->load('items');

            return $order;
        });

        return response()->json([
            'success' => true,
            'message' => 'Order created successfully',
            'data' => new OrderResource($order),
        ], 201);
    }

    /**
     * Display the specified order.
     *
     * @param Order $order
     * @return JsonResponse
     */
    public function show(Order $order): JsonResponse
    {
        // Check if the order belongs to the authenticated user
        if ($order->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        $order->load(['items', 'payments']);

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
        ]);
    }

    /**
     * Update the specified order.
     *
     * @param UpdateOrderRequest $request
     * @param Order $order
     * @return JsonResponse
     */
    public function update(UpdateOrderRequest $request, Order $order): JsonResponse
    {
        // Check if the order belongs to the authenticated user
        if ($order->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        $order = DB::transaction(function () use ($request, $order) {
            // Update order fields
            if ($request->has('status')) {
                $order->status = $request->input('status');
            }

            if ($request->has('notes')) {
                $order->notes = $request->input('notes');
            }

            $order->save();

            // Update items if provided
            if ($request->has('items')) {
                // Delete existing items
                $order->items()->delete();

                // Create new items
                foreach ($request->input('items') as $itemData) {
                    $order->items()->create([
                        'product_name' => $itemData['product_name'],
                        'quantity' => $itemData['quantity'],
                        'price' => $itemData['price'],
                        'subtotal' => $itemData['quantity'] * $itemData['price'],
                    ]);
                }

                // Recalculate total
                $order->calculateTotal();
            }

            $order->refresh();
            $order->load('items');

            return $order;
        });

        return response()->json([
            'success' => true,
            'message' => 'Order updated successfully',
            'data' => new OrderResource($order),
        ]);
    }

    /**
     * Remove the specified order.
     *
     * @param Order $order
     * @return JsonResponse
     */
    public function destroy(Order $order): JsonResponse
    {
        // Check if the order belongs to the authenticated user
        if ($order->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        // Check if the order can be deleted (no associated payments)
        if (!$order->canBeDeleted()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete order with associated payments',
            ], 422);
        }

        $order->delete();

        return response()->json([
            'success' => true,
            'message' => 'Order deleted successfully',
        ]);
    }

    /**
     * Confirm an order (change status to confirmed).
     *
     * @param Order $order
     * @return JsonResponse
     */
    public function confirm(Order $order): JsonResponse
    {
        // Check if the order belongs to the authenticated user
        if ($order->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        if ($order->status !== Order::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending orders can be confirmed',
            ], 422);
        }

        $order->update(['status' => Order::STATUS_CONFIRMED]);
        $order->load('items');

        return response()->json([
            'success' => true,
            'message' => 'Order confirmed successfully',
            'data' => new OrderResource($order),
        ]);
    }

    /**
     * Cancel an order (change status to cancelled).
     *
     * @param Order $order
     * @return JsonResponse
     */
    public function cancel(Order $order): JsonResponse
    {
        // Check if the order belongs to the authenticated user
        if ($order->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            return response()->json([
                'success' => false,
                'message' => 'Order is already cancelled',
            ], 422);
        }

        if ($order->hasPayments()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel order with associated payments',
            ], 422);
        }

        $order->update(['status' => Order::STATUS_CANCELLED]);
        $order->load('items');

        return response()->json([
            'success' => true,
            'message' => 'Order cancelled successfully',
            'data' => new OrderResource($order),
        ]);
    }
}

