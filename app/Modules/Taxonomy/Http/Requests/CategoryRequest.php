<?php

namespace App\Modules\Taxonomy\Http\Requests;

use App\Modules\SEO\Http\Requests\Concerns\ValidatesSeoInput;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    use ValidatesSeoInput;

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $category = $this->route('category');

        if ($category instanceof Category) {
            return $user->can('update', $category);
        }

        return $user->can('create', Category::class);
    }

    public function rules(): array
    {
        $category = $this->route('category');
        $slugRule = Rule::unique('categories', 'slug');

        if ($category instanceof Category) {
            $slugRule->ignore($category->getKey());
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $slugRule],
            'description' => ['nullable', 'string', 'max:1000'],
            ...$this->seoRules(),
        ];
    }
}
