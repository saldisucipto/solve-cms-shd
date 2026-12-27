<?php

namespace App\Modules\SEO\Services;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\SEO\Models\Redirect;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

final class RedirectManager
{
    private const RESERVED_PREFIXES = ['admin', 'storage', 'up', 'sitemap', 'robots'];

    public function normalizeSource(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = parse_url($path, PHP_URL_PATH) ?: '/';
        $path = preg_replace('#/+#', '/', '/'.ltrim($path, '/')) ?: '/';

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    public function resolve(string $path): ?Redirect
    {
        $normalized = $this->normalizeSource($path);

        if ($this->isTechnicalPath($normalized)) {
            return null;
        }

        return Redirect::query()
            ->where('source_path', $normalized)
            ->where('is_active', true)
            ->first();
    }

    public function recordHit(Redirect $redirect): void
    {
        Redirect::query()->whereKey($redirect->getKey())->update([
            'hits' => $redirect->hits + 1,
            'last_hit_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, ?Redirect $existing = null): Redirect
    {
        $source = $this->normalizeSource((string) ($data['source_path'] ?? ''));
        $destination = trim((string) ($data['destination_url'] ?? ''));
        $status = (int) ($data['status_code'] ?? 301);
        $active = filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $errors = [];

        if ($source === '/' || ! str_starts_with($source, '/')) {
            $errors['source_path'][] = 'Source path harus diawali dengan "/" dan tidak boleh root.';
        }

        if ($this->isTechnicalPath($source)) {
            $errors['source_path'][] = 'Source path berada pada area teknis yang dilindungi.';
        }

        $destination = $this->normalizeDestination($destination);

        if ($destination === null) {
            $errors['destination_url'][] = 'Destination URL harus berupa path yang valid atau URL http/https.';
        }

        if (! in_array($status, [301, 302], true)) {
            $errors['status_code'][] = 'Status redirect harus 301 atau 302.';
        }

        $duplicate = Redirect::query()->where('source_path', $source);

        if ($existing !== null) {
            $duplicate->whereKeyNot($existing->getKey());
        }

        if ($duplicate->exists()) {
            $errors['source_path'][] = 'Source path sudah digunakan oleh redirect lain.';
        }

        if ($destination !== null) {
            if ($this->normalizeSource($destination) === $source) {
                $errors['destination_url'][] = 'Destination tidak boleh sama dengan source (redirect loop).';
            }

            $loopKey = $existing?->getKey();
            if ($this->wouldLoop($source, $destination, $loopKey)) {
                $errors['destination_url'][] = 'Redirect ini akan membentuk loop dengan redirect lain.';
            }

            if ($active && $this->destinationIsActiveSource($destination, $loopKey)) {
                $errors['destination_url'][] = 'Destination adalah source redirect lain (rantai redirect tidak diizinkan).';
            }

            if ($active && $this->sourceIsActiveDestination($source, $loopKey)) {
                $errors['source_path'][] = 'Source path adalah destination redirect lain (rantai redirect tidak diizinkan).';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $attributes = [
            'source_path' => $source,
            'destination_url' => $destination,
            'status_code' => $status,
            'is_active' => $active,
        ];

        if ($existing !== null) {
            $existing->fill($attributes);
            $existing->save();

            return $existing->refresh();
        }

        return Redirect::query()->create($attributes);
    }

    public function delete(Redirect $redirect): void
    {
        $redirect->delete();
    }

    public function createFromSlugChange(Model $model, string $oldSlug, string $newSlug): ?Redirect
    {
        $oldSlug = trim($oldSlug);
        $newSlug = trim($newSlug);

        if ($oldSlug === '' || $newSlug === '' || $oldSlug === $newSlug) {
            return null;
        }

        $source = $this->sourceForModel($model, $oldSlug);
        $destination = $this->destinationForModel($model, $newSlug);

        if ($source === null || $destination === null || $this->isTechnicalPath($source)) {
            return null;
        }

        if ($this->sourceUsedByOtherContent($model, $oldSlug)) {
            return null;
        }

        if ($this->wouldLoop($source, $destination, null)) {
            return null;
        }

        Redirect::query()
            ->where('is_active', true)
            ->where('destination_url', $source)
            ->update([
                'destination_url' => $destination,
                'status_code' => 301,
                'updated_at' => now(),
            ]);

        $existing = Redirect::query()->where('source_path', $source)->first();

        if ($existing !== null) {
            $existing->update([
                'destination_url' => $destination,
                'status_code' => 301,
                'is_active' => true,
            ]);

            return $existing->refresh();
        }

        try {
            return $this->save([
                'source_path' => $source,
                'destination_url' => $destination,
                'status_code' => 301,
                'is_active' => true,
            ]);
        } catch (ValidationException) {
            return null;
        }
    }

    private function normalizeDestination(?string $destination): ?string
    {
        $destination = trim((string) $destination);

        if ($destination === '' || preg_match('/[\x00-\x1F\x7F]/', $destination) === 1) {
            return null;
        }

        if (str_starts_with($destination, '/') && ! str_starts_with($destination, '//')) {
            return $this->normalizeSource($destination);
        }

        if (filter_var($destination, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($destination, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $destination : null;
    }

    private function isTechnicalPath(string $path): bool
    {
        $first = explode('/', ltrim($path, '/'))[0] ?? '';

        return in_array($first, self::RESERVED_PREFIXES, true);
    }

    private function destinationIsActiveSource(string $destination, mixed $ignoreId): bool
    {
        if (str_starts_with($destination, 'http://') || str_starts_with($destination, 'https://')) {
            $destination = (string) parse_url($destination, PHP_URL_PATH);
        }

        $destination = $this->normalizeSource($destination);

        $query = Redirect::query()->where('source_path', $destination)->where('is_active', true);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }

    private function sourceIsActiveDestination(string $source, mixed $ignoreId): bool
    {
        return Redirect::query()
            ->where('is_active', true)
            ->where('destination_url', $source)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    private function wouldLoop(string $source, string $destination, mixed $ignoreId): bool
    {
        $current = $destination;
        $visited = [$source];

        for ($depth = 0; $depth < 10; $depth++) {
            if (str_starts_with($current, 'http://') || str_starts_with($current, 'https://')) {
                $current = (string) parse_url($current, PHP_URL_PATH);
            }

            $current = $this->normalizeSource($current);

            if (in_array($current, $visited, true)) {
                return true;
            }

            $visited[] = $current;

            $query = Redirect::query()->where('source_path', $current)->where('is_active', true);

            if ($ignoreId !== null) {
                $query->whereKeyNot($ignoreId);
            }

            $next = $query->first();

            if ($next === null) {
                return false;
            }

            $current = $next->destination_url;
        }

        return true;
    }

    private function sourceForModel(Model $model, string $slug): ?string
    {
        return match (true) {
            $model instanceof Page => '/'.$slug,
            $model instanceof Post => '/blog/'.$slug,
            $model instanceof Category => '/category/'.$slug,
            $model instanceof Tag => '/tag/'.$slug,
            default => null,
        };
    }

    private function destinationForModel(Model $model, string $slug): ?string
    {
        return match (true) {
            $model instanceof Page => '/'.$slug,
            $model instanceof Post => '/blog/'.$slug,
            $model instanceof Category => '/category/'.$slug,
            $model instanceof Tag => '/tag/'.$slug,
            default => null,
        };
    }

    private function sourceUsedByOtherContent(Model $model, string $slug): bool
    {
        return match (true) {
            $model instanceof Page => Page::query()->where('slug', $slug)->whereKeyNot($model->getKey())->exists(),
            $model instanceof Post => Post::query()->where('slug', $slug)->whereKeyNot($model->getKey())->exists(),
            $model instanceof Category => Category::query()->where('slug', $slug)->whereKeyNot($model->getKey())->exists(),
            $model instanceof Tag => Tag::query()->where('slug', $slug)->whereKeyNot($model->getKey())->exists(),
            default => true,
        };
    }
}
