<?php

namespace App\Http\Requests;

use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', InventoryRequest::class);
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => ['required', 'integer', 'distinct', Rule::exists('inventory_items', 'id')->whereNull('archived_at')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'resubmit_of' => ['nullable', 'integer', 'exists:inventory_requests,id'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isEmpty()) {
                $branches = InventoryItem::whereKey(collect($this->input('items'))->pluck('inventory_item_id'))->distinct()->pluck('branch_id');

                if ($branches->count() > 1) {
                    $validator->errors()->add('items', 'All items in a request must be from the same branch.');
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one item.',
            'items.*.inventory_item_id.distinct' => 'An item can only be added once.',
            'items.*.inventory_item_id.exists' => 'This item is not available. It may have been archived.',
            'items.*.inventory_item_id.required' => 'Select an item.',
            'items.*.quantity.required' => 'Enter a quantity.',
            'items.*.quantity.gt' => 'Quantity must be greater than zero.',
        ];
    }
}
