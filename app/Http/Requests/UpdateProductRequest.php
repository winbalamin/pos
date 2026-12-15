<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'inventory_code' => Str::upper(trim((string) $this->input('inventory_code'))),
            'name' => trim((string) $this->input('name')),
            'unit' => trim((string) $this->input('unit')),
        ]);

        if ($this->has('unit_price')) {
            $this->merge([
                'unit_price' => filled($this->input('unit_price')) ? $this->input('unit_price') : 0,
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Product $product */
        $product = $this->route('product');

        return [
            'inventory_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'inventory_code')->ignore($product->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'max:999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'inventory_code.unique' => 'This inventory code is already used by another product.',
            'unit_price.min' => 'The unit price cannot be negative.',
            'unit_price.decimal' => 'The unit price may have at most 2 decimal places.',
        ];
    }
}
