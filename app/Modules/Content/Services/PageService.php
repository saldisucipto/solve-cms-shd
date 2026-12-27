<?php

namespace App\Modules\Content\Services;

use App\Core\Support\Slug;
use App\Modules\Content\Models\Page;
use App\Modules\Users\Models\User;

class PageService
{
    public function create(array $data, User $author): Page
    {
        $page = new Page;
        $page->user_id = $author->id;
        $page->fill($this->attributes($data));
        $page->slug = Slug::unique(($data['slug'] ?? null) ?: $data['title'], 'pages');
        $page->save();

        return $page;
    }

    public function update(Page $page, array $data): Page
    {
        $slugSource = filled($data['slug'] ?? null) ? $data['slug'] : $page->slug;

        $page->fill($this->attributes($data));
        $page->slug = Slug::unique($slugSource, 'pages', $page->getKey());
        $page->save();

        return $page->refresh();
    }

    public function delete(Page $page): void
    {
        $page->delete();
    }

    private function attributes(array $data): array
    {
        return [
            'title' => $data['title'],
            'content' => $data['content'] ?? null,
            'status' => $data['status'],
            'template' => ($data['template'] ?? null) ?: 'default',
            'meta_title' => ($data['meta_title'] ?? null) ?: null,
            'meta_description' => ($data['meta_description'] ?? null) ?: null,
        ];
    }
}
