<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShopSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'address' => filled($this->input('address')) ? trim((string) $this->input('address')) : null,
            'phone' => filled($this->input('phone')) ? trim((string) $this->input('phone')) : null,
            'email' => filled($this->input('email')) ? trim((string) $this->input('email')) : null,
            'currency' => strtoupper(trim((string) $this->input('currency'))),
            'invoice_footer' => filled($this->input('invoice_footer')) ? trim((string) $this->input('invoice_footer')) : null,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'currency' => ['required', 'string', 'max:10'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Shop name is required.',
            'currency.required' => 'Currency is required.',
            'email.email' => 'Enter a valid email address.',
        ];
    }
}
