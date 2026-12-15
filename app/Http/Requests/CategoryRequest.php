<?php

namespace App\Http\Requests;

use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', function (string $attribute, mixed $value, Closure $fail) {
                // "meat" and "Meat" are the same category on every database.
                $taken = Category::whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                    ->when($this->route('category'), fn ($q, $category) => $q->whereKeyNot($category->id))
                    ->exists();

                if ($taken) {
                    $fail('This category already exists.');
                }
            }],
        ];
    }
}
