<?php

namespace App\Modules\Themes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'service_interest' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => trim((string) $this->input('full_name')),
            'company_name' => trim((string) $this->input('company_name')) ?: null,
            'email' => trim((string) $this->input('email')),
            'phone' => trim((string) $this->input('phone')) ?: null,
            'service_interest' => trim((string) $this->input('service_interest')) ?: null,
        ]);
    }
}
