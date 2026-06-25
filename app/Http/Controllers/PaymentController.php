<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class PaymentController extends ApiController
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Payment::with('order')
            ->whereHas('order', fn ($q) => $q->where('user_id', Auth::id()));

        $payments = $query->latest()->paginate($request->input('per_page', 15));

        return $this->paginated(PaymentResource::collection($payments)->resource);
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $order = Order::with('payments')->findOrFail($request->input('order_id'));

        if ($order->user_id !== Auth::id()) {
            return $this->error('You do not have permission to pay for this order.', 403);
        }

        if (!$order->isConfirmed()) {
            return $this->error(
                'Payments can only be processed for confirmed orders. Current status: ' . $order->status,
                422
            );
        }

        try {
            $payment = $this->paymentService->process(
                $order,
                $request->input('payment_method'),
                $request->input('gateway_data', [])
            );
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }

        $payment->load('order');

        $statusCode = $payment->status === 'successful' ? 201 : 422;
        $message = $payment->status === 'successful'
            ? 'Payment processed successfully.'
            : 'Payment processing failed.';

        return $this->success(new PaymentResource($payment), $message, $statusCode);
    }

    public function show(Payment $payment): JsonResponse
    {
        if ($payment->order->user_id !== Auth::id()) {
            return $this->error('You do not have permission to view this payment.', 403);
        }

        $payment->load('order');

        return $this->success(new PaymentResource($payment));
    }

    public function orderPayments(Request $request, Order $order): JsonResponse
    {
        if ($order->user_id !== Auth::id()) {
            return $this->error('You do not have permission to view payments for this order.', 403);
        }

        $payments = $order->payments()
            ->latest()
            ->paginate($request->input('per_page', 15));

        return $this->paginated(PaymentResource::collection($payments)->resource);
    }

    public function gateways(): JsonResponse
    {
        return $this->success([
            'available_gateways' => $this->paymentService->availableGateways(),
        ]);
    }
}
