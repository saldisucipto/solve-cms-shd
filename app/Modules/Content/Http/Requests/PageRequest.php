<?php

namespace App\Modules\Content\Http\Requests;

use App\Modules\Content\Models\Page;
use App\Modules\SEO\Http\Requests\Concerns\ValidatesSeoInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PageRequest extends FormRequest
{
    use ValidatesSeoInput;

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $page = $this->route('page');

        if ($page instanceof Page) {
            return $user->can('update', $page);
        }

        return $user->can('create', Page::class);
    }

    public function rules(): array
    {
        $page = $this->route('page');
        $slugRule = Rule::unique('pages', 'slug');

        if ($page instanceof Page) {
            $slugRule->ignore($page->getKey());
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $slugRule],
            'content' => ['nullable', 'string'],
            'status' => ['required', Rule::in(Page::STATUSES)],
            'template' => ['nullable', 'string', Rule::in(Page::TEMPLATES)],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            ...$this->seoRules(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('slug')) {
                return;
            }

            $slug = Str::slug(filled($this->input('slug')) ? (string) $this->input('slug') : (string) $this->input('title'));

            if ($slug !== '' && in_array($slug, (array) config('cms.reserved_slugs', []), true)) {
                $validator->errors()->add('slug', 'The slug is reserved by the application.');
            }
        });
    }
}
