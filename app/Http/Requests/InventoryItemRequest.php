<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('inventory_items', 'name')->ignore($this->route('inventoryItem'))],
            'category_id' => ['required', 'exists:categories,id'],
            'location' => ['required', 'string', 'max:100'],
            'qty_on_hand' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'unit' => ['required', 'string', 'max:20'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'An item with this name already exists. If you cannot see it, check the Archived tab and restore it.'];
    }
}
