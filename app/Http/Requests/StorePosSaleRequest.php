<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePosSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_name' => filled($this->input('customer_name')) ? trim((string) $this->input('customer_name')) : null,
            'customer_phone' => filled($this->input('customer_phone')) ? trim((string) $this->input('customer_phone')) : null,
            'remarks' => filled($this->input('remarks')) ? trim((string) $this->input('remarks')) : null,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.batch_id' => ['required', 'integer', 'exists:product_batches,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999999.99'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lines.required' => 'Add at least one batch to the sale.',
            'lines.min' => 'Add at least one batch to the sale.',
            'lines.*.quantity.gt' => 'Quantity must be greater than zero.',
            'lines.*.quantity.decimal' => 'Quantity may have at most 2 decimal places.',
        ];
    }
}
