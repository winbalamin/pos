<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InventoryFilterRequest extends FormRequest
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
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'mfg_from' => ['nullable', 'date'],
            'mfg_to' => ['nullable', 'date', 'after_or_equal:mfg_from'],
            'exp_from' => ['nullable', 'date'],
            'exp_to' => ['nullable', 'date', 'after_or_equal:exp_from'],
            'expiry' => ['nullable', 'in:expired,expiring,ok,out'],
        ];
    }

    /**
     * Validated filters with every key present.
     *
     * @return array{search: ?string, product_id: ?int, mfg_from: ?string, mfg_to: ?string, exp_from: ?string, exp_to: ?string, expiry: ?string}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'search' => filled($validated['search'] ?? null) ? trim((string) $validated['search']) : null,
            'product_id' => isset($validated['product_id']) ? (int) $validated['product_id'] : null,
            'mfg_from' => $validated['mfg_from'] ?? null,
            'mfg_to' => $validated['mfg_to'] ?? null,
            'exp_from' => $validated['exp_from'] ?? null,
            'exp_to' => $validated['exp_to'] ?? null,
            'expiry' => $validated['expiry'] ?? null,
        ];
    }
}
