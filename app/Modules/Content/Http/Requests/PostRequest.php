<?php

namespace App\Modules\Content\Http\Requests;

use App\Modules\Content\Models\Post;
use App\Modules\SEO\Http\Requests\Concerns\ValidatesSeoInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PostRequest extends FormRequest
{
    use ValidatesSeoInput;

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $post = $this->route('post');

        if ($post instanceof Post) {
            if (! $user->can('update', $post)) {
                return false;
            }
        } elseif (! $user->can('create', Post::class)) {
            return false;
        }

        if (in_array($this->input('status'), [Post::STATUS_PUBLISHED, Post::STATUS_SCHEDULED], true)) {
            return $user->can('publish', Post::class);
        }

        return true;
    }

    public function rules(): array
    {
        $post = $this->route('post');
        $slugRule = Rule::unique('posts', 'slug');

        if ($post instanceof Post) {
            $slugRule->ignore($post->getKey());
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $slugRule],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'tag_ids' => ['array'],
            'tag_ids.*' => ['integer', Rule::exists('tags', 'id')],
            'featured_image' => ['nullable', 'string', 'max:2048'],
            'status' => ['required', Rule::in(Post::STATUSES)],
            'published_at' => ['nullable', 'date', 'required_if:status,'.Post::STATUS_SCHEDULED],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            ...$this->seoRules(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tag_ids' => $this->input('tag_ids', []),
        ]);
    }
}
