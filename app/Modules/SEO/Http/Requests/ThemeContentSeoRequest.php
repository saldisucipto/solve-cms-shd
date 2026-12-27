<?php

namespace App\Modules\SEO\Http\Requests;

use App\Modules\SEO\Http\Requests\Concerns\ValidatesSeoInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ThemeContentSeoRequest extends FormRequest
{
    use ValidatesSeoInput;

    public function authorize(): bool
    {
        return $this->user()?->can('seo.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'subject_type' => ['required', Rule::in(['theme-service', 'theme-industry'])],
            'subject_id' => ['required', 'string', 'max:120', 'alpha_dash'],
            ...$this->seoRules(),
        ];
    }
}
