<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'An order must have at least one item.',
            'items.min' => 'An order must have at least one item.',
            'items.*.product_name.required' => 'Each item must have a product name.',
            'items.*.quantity.min' => 'Item quantity must be at least 1.',
            'items.*.price.min' => 'Item price must be greater than zero.',
        ];
    }
}
