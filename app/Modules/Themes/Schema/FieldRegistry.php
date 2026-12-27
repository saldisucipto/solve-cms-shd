<?php

namespace App\Modules\Themes\Schema;

use Illuminate\Support\Str;

final class FieldRegistry
{
    public const TYPES = [
        'text',
        'textarea',
        'number',
        'boolean',
        'select',
        'color',
        'image',
        'url',
        'email',
        'repeater',
    ];

    public function normalizeFields(array $fields, string $prefix, bool $allowRepeater = true): array
    {
        $normalized = [];

        foreach ($fields as $name => $definition) {
            if (! is_string($name) || preg_match('/^[a-z0-9][a-z0-9_]*$/', $name) !== 1 || strlen($name) > 64) {
                throw new ThemeSchemaException('Invalid field name at '.$prefix.'.');
            }

            if (! is_array($definition) || array_is_list($definition)) {
                throw new ThemeSchemaException('Field definition must be an object at '.$prefix.'.'.$name.'.');
            }

            $normalized[$name] = $this->normalizeField($name, $definition, $prefix.'.'.$name, $allowRepeater);
        }

        return $normalized;
    }

    public function defaultsFor(array $fields): array
    {
        $defaults = [];

        foreach ($fields as $name => $field) {
            $defaults[$name] = $field['default'];
        }

        return $defaults;
    }

    /**
     * @param  array<int, string>  $errors
     */
    public function validateFields(array $fields, mixed $input, string $prefix, array &$errors, bool $enforceRequired = true): array
    {
        if ($input === null) {
            $input = [];
        }

        if (! is_array($input) || ($input !== [] && array_is_list($input))) {
            $errors[$prefix] = 'This value must be an object.';
            $input = [];
        }

        $values = [];

        foreach ($fields as $name => $field) {
            $path = $prefix.'.'.$name;
            $provided = array_key_exists($name, $input);
            $value = $provided ? $input[$name] : $field['default'];

            if ($provided && $value === null && $enforceRequired && $field['required'] && $field['type'] !== 'boolean') {
                $errors[$path] = 'This field is required.';
                $values[$name] = $field['default'];

                continue;
            }

            $values[$name] = $this->validateValue($field, $value, $path, $errors, $enforceRequired);
        }

        return $values;
    }

    private function normalizeField(string $name, array $definition, string $path, bool $allowRepeater): array
    {
        $type = $definition['type'] ?? null;

        if (! is_string($type) || ! in_array($type, self::TYPES, true)) {
            throw new ThemeSchemaException('Unsupported field type at '.$path.'.');
        }

        $field = [
            'type' => $type,
            'label' => $this->optionalLabel($definition['label'] ?? null, Str::headline($name), $path.' label'),
            'description' => $this->optionalDescription($definition['description'] ?? null, $path.' description'),
            'required' => $this->optionalBoolean($definition['required'] ?? false, $path.' required'),
            'default' => null,
        ];

        if ($type === 'repeater' && ! $allowRepeater) {
            throw new ThemeSchemaException('Nested repeaters are not supported at '.$path.'.');
        }

        if (in_array($type, ['text', 'textarea'], true)) {
            $field['max_length'] = $this->optionalInteger(
                $definition['max_length'] ?? null,
                $type === 'text' ? 255 : 20000,
                1,
                100000,
                $path.' max_length',
            );
        }

        if ($type === 'textarea') {
            $field['rows'] = $this->optionalInteger($definition['rows'] ?? null, 4, 1, 50, $path.' rows');
        }

        if ($type === 'number') {
            $field['min'] = $this->optionalNumber($definition['min'] ?? null, $path.' min');
            $field['max'] = $this->optionalNumber($definition['max'] ?? null, $path.' max');

            if ($field['min'] !== null && $field['max'] !== null && $field['min'] > $field['max']) {
                throw new ThemeSchemaException('Number field min cannot exceed max at '.$path.'.');
            }
        }

        if ($type === 'select') {
            $field['options'] = $this->normalizeOptions($definition['options'] ?? null, $path);
        }

        if ($type === 'repeater') {
            $itemSchemas = $definition['fields'] ?? null;

            if (! is_array($itemSchemas) || array_is_list($itemSchemas) || $itemSchemas === []) {
                throw new ThemeSchemaException('Repeater fields must be a non-empty object at '.$path.'.');
            }

            $field['fields'] = $this->normalizeFields($itemSchemas, $path, false);
            $field['min_items'] = $this->optionalInteger($definition['min_items'] ?? null, 0, 0, 100, $path.' min_items');
            $field['max_items'] = $this->optionalInteger($definition['max_items'] ?? null, 20, 1, 100, $path.' max_items');

            if ($field['min_items'] > $field['max_items']) {
                throw new ThemeSchemaException('Repeater min_items cannot exceed max_items at '.$path.'.');
            }
        }

        $rawDefault = $definition['default'] ?? $this->naturalDefault($field);
        $errors = [];
        $field['default'] = $this->validateValue($field, $rawDefault, $path, $errors, false);

        if ($errors !== []) {
            throw new ThemeSchemaException('Invalid default value at '.$path.': '.reset($errors));
        }

        return $field;
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function validateValue(array $field, mixed $value, string $path, array &$errors, bool $enforceRequired): mixed
    {
        if ($value === null) {
            $value = $field['default'];
        }

        $normalized = match ($field['type']) {
            'text' => $this->validateText($field, $value, $path, $errors, true),
            'textarea' => $this->validateText($field, $value, $path, $errors, false),
            'number' => $this->validateNumber($field, $value, $path, $errors),
            'boolean' => $this->validateBoolean($value, $path, $errors),
            'select' => $this->validateSelect($field, $value, $path, $errors),
            'color' => $this->validateColor($value, $path, $errors),
            'image' => $this->validateImage($value, $path, $errors),
            'url' => $this->validateUrl($value, $path, $errors),
            'email' => $this->validateEmail($value, $path, $errors),
            'repeater' => $this->validateRepeater($field, $value, $path, $errors),
            default => null,
        };

        if ($enforceRequired && $field['required'] && $field['type'] !== 'boolean' && $this->isEmpty($normalized)) {
            $errors[$path] = 'This field is required.';
        }

        return $normalized;
    }

    private function validateText(array $field, mixed $value, string $path, array &$errors, bool $trim): string
    {
        if (! is_string($value)) {
            $errors[$path] = 'This value must be text.';

            return (string) $field['default'];
        }

        $value = $trim ? trim($value) : $value;

        if (mb_strlen($value) > $field['max_length']) {
            $errors[$path] = 'This value is too long (maximum '.$field['max_length'].' characters).';

            return (string) $field['default'];
        }

        return $value;
    }

    private function validateNumber(array $field, mixed $value, string $path, array &$errors): int|float|null
    {
        if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
            $errors[$path] = 'This value must be a number.';

            return $field['default'];
        }

        $number = $value + 0;

        if (! is_finite((float) $number)) {
            $errors[$path] = 'This value must be a finite number.';

            return $field['default'];
        }

        if ($field['min'] !== null && $number < $field['min']) {
            $errors[$path] = 'This value must be at least '.$field['min'].'.';
        }

        if ($field['max'] !== null && $number > $field['max']) {
            $errors[$path] = 'This value must not exceed '.$field['max'].'.';
        }

        return $number;
    }

    private function validateBoolean(mixed $value, string $path, array &$errors): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (in_array($value, [0, 1, '0', '1', 'true', 'false', 'on', 'off'], true)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
        }

        $errors[$path] = 'This value must be true or false.';

        return false;
    }

    private function validateSelect(array $field, mixed $value, string $path, array &$errors): string
    {
        if (! is_scalar($value)) {
            $errors[$path] = 'This value must be one of the available options.';

            return (string) $field['default'];
        }

        $value = (string) $value;

        if (! array_key_exists($value, $field['options'])) {
            $errors[$path] = 'This value must be one of the available options.';

            return (string) $field['default'];
        }

        return $value;
    }

    private function validateColor(mixed $value, string $path, array &$errors): string
    {
        if (! is_string($value)) {
            $errors[$path] = 'This value must be a color.';

            return '';
        }

        $value = trim($value);

        if ($value === '') {
            return '';
        }

        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value) !== 1) {
            $errors[$path] = 'This value must be a hexadecimal color.';

            return '';
        }

        return strtolower($value);
    }

    private function validateImage(mixed $value, string $path, array &$errors): string
    {
        if (! is_string($value)) {
            $errors[$path] = 'This value must be a media path or URL.';

            return '';
        }

        $value = trim($value);

        if ($value === '') {
            return '';
        }

        if (strlen($value) > 2048 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1 || str_contains($value, '\\')) {
            $errors[$path] = 'This value is not a valid media path or URL.';

            return '';
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $value) === 1
            && preg_match('/^https?:\/\//i', $value) !== 1) {
            $errors[$path] = 'This value must use an http or https URL.';

            return '';
        }

        return $value;
    }

    private function validateUrl(mixed $value, string $path, array &$errors): string
    {
        if (! is_string($value)) {
            $errors[$path] = 'This value must be a URL.';

            return '';
        }

        $value = trim($value);

        if ($value === '') {
            return '';
        }

        if (strlen($value) > 2048 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1 || str_contains($value, '\\')) {
            $errors[$path] = 'This value is not a valid URL.';

            return '';
        }

        if (str_starts_with($value, '/')) {
            if (str_starts_with($value, '//') || preg_match('/\s/', $value) === 1) {
                $errors[$path] = 'This value is not a valid URL.';

                return '';
            }

            return $value;
        }

        if (filter_var($value, FILTER_VALIDATE_URL) === false
            || preg_match('/^https?:\/\//i', $value) !== 1) {
            $errors[$path] = 'This value must be an http or https URL.';

            return '';
        }

        return $value;
    }

    private function validateEmail(mixed $value, string $path, array &$errors): string
    {
        if (! is_string($value)) {
            $errors[$path] = 'This value must be an email address.';

            return '';
        }

        $value = trim($value);

        if ($value === '') {
            return '';
        }

        if (strlen($value) > 255 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $errors[$path] = 'This value must be a valid email address.';

            return '';
        }

        return $value;
    }

    private function validateRepeater(array $field, mixed $value, string $path, array &$errors): array
    {
        if ($value === null) {
            $value = [];
        }

        if (! is_array($value)) {
            $errors[$path] = 'This value must be a list.';

            return [];
        }

        $items = array_values($value);

        if (count($items) < $field['min_items']) {
            $errors[$path] = 'At least '.$field['min_items'].' item(s) are required.';
        }

        if (count($items) > $field['max_items']) {
            $errors[$path] = 'No more than '.$field['max_items'].' item(s) are allowed.';

            return [];
        }

        $normalized = [];

        foreach ($items as $index => $item) {
            if (! is_array($item) || array_is_list($item)) {
                $errors[$path.'.'.$index] = 'Each item must be an object.';

                continue;
            }

            $normalized[] = $this->validateFields(
                $field['fields'],
                $item,
                $path.'.'.$index,
                $errors,
            );
        }

        return $normalized;
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null
            || (is_string($value) && trim($value) === '')
            || (is_array($value) && $value === []);
    }

    private function naturalDefault(array $field): mixed
    {
        return match ($field['type']) {
            'number' => $field['min'] ?? (($field['max'] !== null && $field['max'] < 0) ? $field['max'] : 0),
            'boolean' => false,
            'select' => array_key_first($field['options']),
            'color' => '#000000',
            'repeater' => [],
            default => '',
        };
    }

    private function normalizeOptions(mixed $options, string $path): array
    {
        if (! is_array($options) || $options === []) {
            throw new ThemeSchemaException('Select fields require a non-empty options object at '.$path.'.');
        }

        $normalized = [];

        if (array_is_list($options)) {
            foreach ($options as $option) {
                if (! is_scalar($option) || (string) $option === '') {
                    throw new ThemeSchemaException('Select options must be scalar labels at '.$path.'.');
                }

                $normalized[(string) $option] = (string) $option;
            }
        } else {
            foreach ($options as $value => $label) {
                if (! is_scalar($value) || ! is_scalar($label)) {
                    throw new ThemeSchemaException('Select options must map scalar values to labels at '.$path.'.');
                }

                $normalized[(string) $value] = (string) $label;
            }
        }

        if ($normalized === []) {
            throw new ThemeSchemaException('Select fields require options at '.$path.'.');
        }

        return $normalized;
    }

    private function optionalLabel(mixed $value, string $default, string $path): string
    {
        if ($value === null) {
            return $default;
        }

        if (! is_string($value) || trim($value) === '' || mb_strlen($value) > 120) {
            throw new ThemeSchemaException('Invalid label at '.$path.'.');
        }

        return trim($value);
    }

    private function optionalDescription(mixed $value, string $path): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value) || mb_strlen($value) > 255) {
            throw new ThemeSchemaException('Invalid description at '.$path.'.');
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function optionalBoolean(mixed $value, string $path): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (in_array($value, [0, 1, '0', '1', 'true', 'false'], true)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        throw new ThemeSchemaException('Expected a boolean at '.$path.'.');
    }

    private function optionalInteger(mixed $value, int $default, int $min, int $max, string $path): int
    {
        if ($value === null) {
            return $default;
        }

        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            throw new ThemeSchemaException('Expected an integer at '.$path.'.');
        }

        $value = (int) $value;

        if ($value < $min || $value > $max) {
            throw new ThemeSchemaException('Integer is out of range at '.$path.'.');
        }

        return $value;
    }

    private function optionalNumber(mixed $value, string $path): int|float|null
    {
        if ($value === null) {
            return null;
        }

        if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
            throw new ThemeSchemaException('Expected a number at '.$path.'.');
        }

        return $value + 0;
    }
}
