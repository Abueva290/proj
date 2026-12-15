<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'inventory_item_id' => ['required', 'integer', Rule::exists('inventory_items', 'id')->whereNull('archived_at')],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
            ...($this->routeIs('stock-in.store') ? [
                'unit_price' => ['required', 'numeric', 'gt:0', 'max:1000000'],
                'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->whereNull('archived_at')],
            ] : []),
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'inventory_item_id.exists' => 'This item is not available. It may have been archived.',
            'supplier_id.exists' => 'This supplier is not available. It may have been archived.',
            'unit_price.required' => 'Please enter the price per unit.',
            'unit_price.gt' => 'The price must be greater than zero.',
        ];
    }
}
