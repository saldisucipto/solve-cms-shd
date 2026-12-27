<?php

namespace App\Modules\Themes\Schema;

use Illuminate\Validation\ValidationException;

final class ThemeSettingsSchema
{
    /**
     * @param  array<string, array<string, mixed>>  $groups
     */
    public function __construct(
        private readonly string $version,
        private readonly array $groups,
        private readonly FieldRegistry $fields,
    ) {}

    public function version(): string
    {
        return $this->version;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function groups(): array
    {
        return $this->groups;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function fields(): array
    {
        $fields = [];

        foreach ($this->groups as $groupKey => $group) {
            foreach ($group['fields'] as $name => $field) {
                $fields[$groupKey.'.'.$name] = $field;
            }
        }

        return $fields;
    }

    public function field(string $path): ?array
    {
        return $this->fields()[$path] ?? null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function defaults(): array
    {
        $defaults = [];

        foreach ($this->groups as $groupKey => $group) {
            $defaults[$groupKey] = $this->fields->defaultsFor($group['fields']);
        }

        return $defaults;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function validate(mixed $input): array
    {
        if ($input === null) {
            $input = [];
        }

        if (! is_array($input) || ($input !== [] && array_is_list($input))) {
            throw ValidationException::withMessages(['settings' => 'Settings must be an object keyed by group.']);
        }

        $errors = [];
        $values = [];

        foreach ($this->groups as $groupKey => $group) {
            $groupInput = $input[$groupKey] ?? [];

            if (! is_array($groupInput)) {
                $errors['settings.'.$groupKey] = 'This value must be an object.';
                $groupInput = [];
            }

            $values[$groupKey] = $this->fields->validateFields(
                $group['fields'],
                $groupInput,
                'settings.'.$groupKey,
                $errors,
            );
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $values;
    }
}
