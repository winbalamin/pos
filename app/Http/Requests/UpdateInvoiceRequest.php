<?php

namespace App\Http\Requests;

use App\Models\Sale;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        /** @var Sale $sale */
        $sale = $this->route('sale');
        $sale->loadMissing('items');

        $rules = [
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array'],
        ];

        foreach ($sale->items as $item) {
            $rules["items.{$item->id}.quantity"] = ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999999.99'];
            $rules["items.{$item->id}.unit_price"] = ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:999999999999.99'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.*.quantity.gt' => 'Quantity must be greater than zero.',
            'items.*.quantity.decimal' => 'Quantity may have at most 2 decimal places.',
            'items.*.quantity.required' => 'Enter a quantity for every invoice line.',
            'items.*.unit_price.min' => 'Unit price cannot be negative.',
            'items.*.unit_price.decimal' => 'Unit price may have at most 2 decimal places.',
            'items.*.unit_price.required' => 'Enter a unit price for every invoice line.',
        ];
    }
}
