<?php

namespace App\Modules\Taxonomy\Http\Requests;

use App\Modules\SEO\Http\Requests\Concerns\ValidatesSeoInput;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TagRequest extends FormRequest
{
    use ValidatesSeoInput;

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $tag = $this->route('tag');

        if ($tag instanceof Tag) {
            return $user->can('update', $tag);
        }

        return $user->can('create', Tag::class);
    }

    public function rules(): array
    {
        $tag = $this->route('tag');
        $slugRule = Rule::unique('tags', 'slug');

        if ($tag instanceof Tag) {
            $slugRule->ignore($tag->getKey());
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $slugRule],
            ...$this->seoRules(),
        ];
    }
}
