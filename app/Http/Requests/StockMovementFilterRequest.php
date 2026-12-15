<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockMovementFilterRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:IN,OUT_POS,ADJUSTMENT'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }

    /**
     * @return array{search: ?string, type: ?string, date_from: ?string, date_to: ?string}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'search' => filled($validated['search'] ?? null) ? trim((string) $validated['search']) : null,
            'type' => $validated['type'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
        ];
    }
}
