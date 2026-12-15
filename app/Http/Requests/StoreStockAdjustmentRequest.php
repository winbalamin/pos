<?php

namespace App\Http\Requests;

use App\Support\Quantity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStockAdjustmentRequest extends FormRequest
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
        return [
            'quantity' => ['required', 'numeric', 'decimal:0,2', 'max:999999999999.99', 'min:-999999999999.99'],
            'remarks' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('quantity')) {
                    return;
                }

                if (Quantity::compare($this->input('quantity'), 0) === 0) {
                    $validator->errors()->add('quantity', 'Adjustment quantity cannot be zero. Use a positive or negative number.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'remarks.required' => 'A reason is required for every stock adjustment.',
            'quantity.decimal' => 'The quantity may have at most 2 decimal places.',
        ];
    }
}
