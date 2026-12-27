<?php

namespace Tests\Feature\Themes;

use App\Modules\Themes\Schema\FieldRegistry;
use App\Modules\Themes\Schema\ThemeSchemaException;
use Tests\TestCase;

class FieldRegistryTest extends TestCase
{
    private FieldRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registry = new FieldRegistry;
    }

    public function test_text_and_textarea_fields_are_validated(): void
    {
        [$value, $errors] = $this->validateField(['type' => 'text', 'max_length' => 5], '  hello  ');
        $this->assertSame('hello', $value);
        $this->assertSame([], $errors);

        [, $errors] = $this->validateField(['type' => 'text', 'max_length' => 5], 'toolong');
        $this->assertArrayHasKey('test.value', $errors);

        [$value, $errors] = $this->validateField(['type' => 'textarea'], " line one\nline two ");
        $this->assertSame(" line one\nline two ", $value);
        $this->assertSame([], $errors);

        [, $errors] = $this->validateField(['type' => 'textarea'], 123);
        $this->assertArrayHasKey('test.value', $errors);
    }

    public function test_required_string_fields_reject_empty_values(): void
    {
        [, $errors] = $this->validateField(['type' => 'text', 'required' => true], '   ');
        $this->assertSame('This field is required.', $errors['test.value']);

        [$value, $errors] = $this->validateField(['type' => 'boolean', 'required' => true], false);
        $this->assertFalse($value);
        $this->assertSame([], $errors);
    }

    public function test_number_fields_validate_bounds(): void
    {
        [$value, $errors] = $this->validateField(['type' => 'number', 'min' => 1, 'max' => 10], '7');
        $this->assertSame(7, $value);
        $this->assertSame([], $errors);

        [, $errors] = $this->validateField(['type' => 'number', 'min' => 1, 'max' => 10], 0);
        $this->assertArrayHasKey('test.value', $errors);

        [, $errors] = $this->validateField(['type' => 'number', 'min' => 1, 'max' => 10], 11);
        $this->assertArrayHasKey('test.value', $errors);

        [, $errors] = $this->validateField(['type' => 'number'], 'abc');
        $this->assertArrayHasKey('test.value', $errors);
    }

    public function test_boolean_fields_normalize_form_values(): void
    {
        foreach (['1', 1, 'true', 'on', true] as $input) {
            [$value, $errors] = $this->validateField(['type' => 'boolean'], $input);
            $this->assertTrue($value);
            $this->assertSame([], $errors);
        }

        foreach (['0', 0, 'false', 'off', false] as $input) {
            [$value, $errors] = $this->validateField(['type' => 'boolean'], $input);
            $this->assertFalse($value);
            $this->assertSame([], $errors);
        }

        [, $errors] = $this->validateField(['type' => 'boolean'], 'maybe');
        $this->assertArrayHasKey('test.value', $errors);
    }

    public function test_select_fields_only_accept_defined_options(): void
    {
        [$value, $errors] = $this->validateField([
            'type' => 'select',
            'options' => ['narrow' => 'Narrow', 'wide' => 'Wide'],
        ], 'wide');

        $this->assertSame('wide', $value);
        $this->assertSame([], $errors);

        [, $errors] = $this->validateField([
            'type' => 'select',
            'options' => ['narrow' => 'Narrow', 'wide' => 'Wide'],
        ], 'huge');

        $this->assertArrayHasKey('test.value', $errors);
    }

    public function test_color_fields_validate_hexadecimal_values(): void
    {
        [$value, $errors] = $this->validateField(['type' => 'color'], '#AABBCC');
        $this->assertSame('#aabbcc', $value);
        $this->assertSame([], $errors);

        [$value, $errors] = $this->validateField(['type' => 'color'], '');
        $this->assertSame('', $value);
        $this->assertSame([], $errors);

        [, $errors] = $this->validateField(['type' => 'color'], 'red');
        $this->assertArrayHasKey('test.value', $errors);
    }

    public function test_image_fields_accept_media_paths_and_http_urls(): void
    {
        foreach (['media/photo.jpg', '/storage/photo.jpg', 'https://example.com/photo.jpg'] as $path) {
            [$value, $errors] = $this->validateField(['type' => 'image'], $path);
            $this->assertSame($path, $value);
            $this->assertSame([], $errors);
        }

        foreach (['javascript:alert(1)', 'media\\photo.jpg'] as $path) {
            [, $errors] = $this->validateField(['type' => 'image'], $path);
            $this->assertArrayHasKey('test.value', $errors, $path);
        }
    }

    public function test_url_fields_accept_http_urls_and_internal_paths(): void
    {
        [$value, $errors] = $this->validateField(['type' => 'url'], '/blog');
        $this->assertSame('/blog', $value);
        $this->assertSame([], $errors);

        [$value, $errors] = $this->validateField(['type' => 'url'], 'https://example.com/page');
        $this->assertSame('https://example.com/page', $value);
        $this->assertSame([], $errors);

        foreach (['javascript:alert(1)', 'ftp://example.com/file', '//evil.example.com', '/path\\to'] as $url) {
            [, $errors] = $this->validateField(['type' => 'url'], $url);
            $this->assertArrayHasKey('test.value', $errors, $url);
        }
    }

    public function test_email_fields_validate_email_addresses(): void
    {
        [$value, $errors] = $this->validateField(['type' => 'email'], 'hello@example.com');
        $this->assertSame('hello@example.com', $value);
        $this->assertSame([], $errors);

        [, $errors] = $this->validateField(['type' => 'email'], 'not-an-email');
        $this->assertArrayHasKey('test.value', $errors);
    }

    public function test_repeater_fields_validate_items_and_limits(): void
    {
        $definition = [
            'type' => 'repeater',
            'max_items' => 2,
            'min_items' => 1,
            'default' => [['label' => 'Default', 'url' => '/']],
            'fields' => [
                'label' => ['type' => 'text', 'required' => true],
                'url' => ['type' => 'url'],
                'ignored' => ['type' => 'text'],
            ],
        ];

        [$value, $errors] = $this->validateField($definition, [
            ['label' => 'Home', 'url' => '/', 'unknown' => 'drop'],
            ['label' => 'Blog', 'url' => 'https://example.com'],
        ]);

        $this->assertSame([], $errors);
        $this->assertCount(2, $value);
        $this->assertSame('Home', $value[0]['label']);
        $this->assertArrayNotHasKey('unknown', $value[0]);

        [, $errors] = $this->validateField($definition, []);
        $this->assertArrayHasKey('test.value', $errors);

        [, $errors] = $this->validateField($definition, [
            ['label' => 'One'],
            ['label' => 'Two'],
            ['label' => 'Three'],
        ]);
        $this->assertArrayHasKey('test.value', $errors);

        [, $errors] = $this->validateField($definition, [['url' => '/']]);
        $this->assertArrayHasKey('test.value.0.label', $errors);

        [, $errors] = $this->validateField($definition, ['not-an-object']);
        $this->assertArrayHasKey('test.value.0', $errors);
    }

    public function test_defaults_are_validated_when_the_schema_is_normalized(): void
    {
        $fields = $this->registry->normalizeFields([
            'title' => ['type' => 'text', 'default' => 'Hello'],
            'primary' => ['type' => 'color', 'default' => '#112233'],
            'layout' => ['type' => 'select', 'options' => ['a' => 'A', 'b' => 'B']],
            'count' => ['type' => 'number', 'min' => 1],
        ], 'test');

        $this->assertSame('Hello', $fields['title']['default']);
        $this->assertSame('#112233', $fields['primary']['default']);
        $this->assertSame('a', $fields['layout']['default']);
        $this->assertSame(1, $fields['count']['default']);
    }

    public function test_invalid_field_definitions_are_rejected(): void
    {
        foreach ([
            [['bad' => ['type' => 'rich_text']], 'Unsupported field type'],
            [['bad' => ['type' => 'select']], 'options'],
            [['bad' => ['type' => 'color', 'default' => 'red']], 'Invalid default value'],
            [['bad' => ['type' => 'number', 'min' => 5, 'max' => 1]], 'min cannot exceed max'],
            [['bad' => ['type' => 'repeater', 'fields' => ['nested' => ['type' => 'repeater', 'fields' => ['x' => ['type' => 'text']]]]]], 'Nested repeaters'],
            [['Bad Key' => ['type' => 'text']], 'Invalid field name'],
        ] as [$fields, $message]) {
            try {
                $this->registry->normalizeFields($fields, 'test');
                $this->fail('Expected schema exception: '.$message);
            } catch (ThemeSchemaException $exception) {
                $this->assertStringContainsString($message, $exception->getMessage());
            }
        }
    }

    private function validateField(array $definition, mixed $value): array
    {
        $fields = $this->registry->normalizeFields(['value' => $definition], 'test');
        $errors = [];
        $values = $this->registry->validateFields($fields, ['value' => $value], 'test', $errors);

        return [$values['value'], $errors];
    }
}
