<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'payment_method' => ['required', 'string'],
            'gateway_data' => ['sometimes', 'array'],
            'gateway_data.card_last_four' => ['sometimes', 'string', 'size:4'],
            'gateway_data.payer_email' => ['sometimes', 'email'],
            'gateway_data.simulate_failure' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.exists' => 'The specified order does not exist.',
        ];
    }
}
