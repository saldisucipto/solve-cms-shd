<?php

namespace App\Modules\Themes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveThemeSectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('themes.customize') ?? false;
    }

    public function rules(): array
    {
        return [
            'sections' => ['required', 'array'],
        ];
    }
}
