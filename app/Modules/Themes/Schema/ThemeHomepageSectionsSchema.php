<?php

namespace App\Modules\Themes\Schema;

use Illuminate\Validation\ValidationException;

final class ThemeHomepageSectionsSchema
{
    /**
     * @param  array<string, array<string, mixed>>  $sections
     */
    public function __construct(
        private readonly string $version,
        private readonly array $sections,
        private readonly FieldRegistry $fields,
    ) {}

    public function version(): string
    {
        return $this->version;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function sections(): array
    {
        return $this->sections;
    }

    public function section(string $key): ?array
    {
        return $this->sections[$key] ?? null;
    }

    /**
     * @return array<string, array{section_key: string, section_type: string, enabled: bool, order: int, content: array}>>
     */
    public function defaults(): array
    {
        $defaults = [];
        $order = 0;

        foreach ($this->sections as $key => $section) {
            $defaults[$key] = [
                'section_key' => $key,
                'section_type' => $section['type'],
                'enabled' => $section['enabled_by_default'],
                'order' => $order,
                'content' => $this->fields->defaultsFor($section['fields']),
            ];

            $order++;
        }

        return $defaults;
    }

    /**
     * @return array<string, array{section_key: string, section_type: string, enabled: bool, order: int, content: array}>
     */
    public function validate(mixed $input): array
    {
        if ($input === null) {
            $input = [];
        }

        if (! is_array($input) || ($input !== [] && array_is_list($input))) {
            throw ValidationException::withMessages(['sections' => 'Sections must be an object keyed by section key.']);
        }

        $errors = [];
        $values = [];
        $defaults = $this->defaults();

        foreach ($this->sections as $key => $section) {
            $default = $defaults[$key];
            $raw = $input[$key] ?? [];

            if (! is_array($raw) || ($raw !== [] && array_is_list($raw))) {
                $errors['sections.'.$key] = 'Each section must be an object.';
                $raw = [];
            }

            $enabled = $this->booleanValue($raw['enabled'] ?? $default['enabled'], 'sections.'.$key.'.enabled', $errors);
            $order = $this->orderValue($raw['order'] ?? $default['order'], 'sections.'.$key.'.order', $errors);

            $content = $this->fields->validateFields(
                $section['fields'],
                $raw['content'] ?? [],
                'sections.'.$key.'.content',
                $errors,
            );

            $values[$key] = [
                'section_key' => $key,
                'section_type' => $section['type'],
                'enabled' => $enabled,
                'order' => $order,
                'content' => $content,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $values;
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function booleanValue(mixed $value, string $path, array &$errors): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (in_array($value, [0, 1, '0', '1', 'true', 'false'], true)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        $errors[$path] = 'This value must be true or false.';

        return false;
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function orderValue(mixed $value, string $path, array &$errors): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        $errors[$path] = 'Order must be a non-negative integer.';

        return 0;
    }
}
