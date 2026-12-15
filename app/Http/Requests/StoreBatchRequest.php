<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $batchNo = trim((string) $this->input('batch_no'));

        $this->merge([
            'batch_no' => $batchNo === '' ? null : $batchNo,
            'remarks' => trim((string) $this->input('remarks')) ?: null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'batch_no' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('product_batches', 'batch_no')
                    ->where(fn ($query) => $query->where('product_id', $this->integer('product_id'))),
            ],
            'mfg_date' => ['required', 'date'],
            'exp_date' => ['required', 'date', 'after_or_equal:mfg_date'],
            'initial_qty' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:999999999999.99'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batch_no.unique' => 'This batch number already exists for the selected product.',
            'exp_date.after_or_equal' => 'The expire date must be on or after the manufacturing date.',
            'initial_qty.gt' => 'The in quantity must be greater than zero.',
            'initial_qty.decimal' => 'The quantity may have at most 2 decimal places.',
        ];
    }
}
