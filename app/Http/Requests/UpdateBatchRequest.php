<?php

namespace App\Http\Requests;

use App\Models\ProductBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBatchRequest extends FormRequest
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
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var ProductBatch $batch */
        $batch = $this->route('batch');

        return [
            'batch_no' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('product_batches', 'batch_no')
                    ->where(fn ($query) => $query->where('product_id', $batch->product_id))
                    ->ignore($batch->id),
            ],
            'mfg_date' => ['required', 'date'],
            'exp_date' => ['required', 'date', 'after_or_equal:mfg_date'],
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
        ];
    }
}
