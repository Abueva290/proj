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
            'name' => ['required', 'string', 'max:255', Rule::unique('inventory_items', 'name')->where('branch_id', $this->input('branch_id'))->ignore($this->route('inventoryItem'))],
            'category_id' => ['required', 'exists:categories,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'location' => ['required', 'string', 'max:100'],
            'qty_on_hand' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'unit' => ['required', 'string', 'max:20'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return ['branch_id.required' => 'Select a branch.', 'name.unique' => 'This branch already has an item with this name. If you cannot see it, check the Archived tab and restore it.'];
    }
}
