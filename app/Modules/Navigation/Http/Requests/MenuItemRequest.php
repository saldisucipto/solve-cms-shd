<?php

namespace App\Modules\Navigation\Http\Requests;

use App\Modules\Navigation\Models\MenuItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $menu = $this->route('menu');

        return $menu !== null && ($this->user()?->can('update', $menu) ?? false);
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(MenuItem::TYPES)],
            'url' => [
                'required',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $type = $this->input('type');

                    if ($type === MenuItem::TYPE_INTERNAL && ! str_starts_with((string) $value, '/')) {
                        $fail('Internal links must start with "/".');
                    }

                    if ($type === MenuItem::TYPE_EXTERNAL) {
                        $scheme = parse_url((string) $value, PHP_URL_SCHEME);

                        if (! filter_var($value, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
                            $fail('External links must be a valid http or https URL.');
                        }
                    }
                },
            ],
        ];
    }
}
