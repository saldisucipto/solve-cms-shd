<?php

namespace App\Modules\Themes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InstallThemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('themes.install') ?? false;
    }

    public function rules(): array
    {
        return [
            'package' => [
                'required',
                'file',
                'mimes:zip',
                'max:'.(int) config('cms.themes.limits.max_upload_kb', 25600),
            ],
        ];
    }
}
