<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['items', 'payments'])
            ->where('user_id', Auth::id());

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->latest()->paginate($request->input('per_page', 15));

        return $this->paginated(OrderResource::collection($orders)->resource);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = DB::transaction(function () use ($request) {
            $order = Order::create([
                'user_id' => Auth::id(),
                'status' => 'pending',
                'notes' => $request->input('notes'),
                'total' => 0,
            ]);

            $total = 0;

            foreach ($request->input('items') as $item) {
                $subtotal = $item['quantity'] * $item['price'];
                $total += $subtotal;

                $order->items()->create([
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $subtotal,
                ]);
            }

            $order->update(['total' => $total]);

            return $order;
        });

        $order->load(['items', 'payments']);

        return $this->success(new OrderResource($order), 'Order created successfully.', 201);
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorizeOrder($order);

        $order->load(['items', 'payments']);

        return $this->success(new OrderResource($order));
    }

    public function update(UpdateOrderRequest $request, Order $order): JsonResponse
    {
        $this->authorizeOrder($order);

        $order = DB::transaction(function () use ($request, $order) {
            $data = $request->validated();

            if (isset($data['items'])) {
                $order->items()->delete();
                $total = 0;

                foreach ($data['items'] as $item) {
                    $subtotal = $item['quantity'] * $item['price'];
                    $total += $subtotal;

                    $order->items()->create([
                        'product_name' => $item['product_name'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'subtotal' => $subtotal,
                    ]);
                }

                $data['total'] = $total;
            }

            unset($data['items']);
            $order->update($data);

            return $order;
        });

        $order->load(['items', 'payments']);

        return $this->success(new OrderResource($order), 'Order updated successfully.');
    }

    public function destroy(Order $order): JsonResponse
    {
        $this->authorizeOrder($order);

        if ($order->hasPayments()) {
            return $this->error(
                'Cannot delete order with associated payments.',
                422
            );
        }

        $order->delete();

        return $this->success(null, 'Order deleted successfully.');
    }

    private function authorizeOrder(Order $order): void
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'You do not have permission to access this order.');
        }
    }
}
