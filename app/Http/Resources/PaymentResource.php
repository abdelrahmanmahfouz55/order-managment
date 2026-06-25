<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'order_id' => $this->order_id,
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'amount' => (float) $this->amount,
            'transaction_id' => $this->transaction_id,
            'gateway_response' => $this->gateway_response,
            'order' => new OrderResource($this->whenLoaded('order')),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
