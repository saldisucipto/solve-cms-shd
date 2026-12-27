@extends('admin.layouts.app')

@section('title', 'Homepage sections')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('admin.themes.show', $manifest->slug) }}" class="text-sm font-medium text-neutral-600 underline-offset-4 hover:text-neutral-950 hover:underline">&larr; {{ $manifest->name }}</a>
                <h2 class="mt-2 text-xl font-semibold tracking-tight">Homepage sections</h2>
                <p class="mt-1 text-sm text-neutral-500">Enable, reorder, and edit the homepage sections for <span class="font-mono">{{ $manifest->slug }}</span>. Changes save as a draft; publish to apply them to the public website.</p>
            </div>

            <x-admin::button variant="secondary" :href="route('admin.themes.customize', $manifest->slug)">
                <x-admin::icon name="fa-solid fa-sliders" size="sm" />
                Theme settings
            </x-admin::button>
        </div>

        @if ($schema->sections->sections() === [])
            <p class="rounded-lg border border-dashed border-neutral-300 bg-white px-4 py-10 text-center text-sm text-neutral-500">
                This theme does not declare homepage sections.
            </p>
        @else
            <form method="POST" action="{{ route('admin.themes.customize.sections.update', $manifest->slug) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-4" data-sections-list>
                    @foreach ($sections as $key => $section)
                        @php
                            $definition = $schema->sections->section($key);
                        @endphp

                        @if ($definition !== null)
                            <section class="rounded-lg border border-neutral-200 bg-white" data-section-card>
                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-100 px-5 py-4">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-base font-semibold tracking-tight">{{ $definition['label'] }}</h3>
                                        <p class="font-mono text-xs text-neutral-400">{{ $key }} &middot; {{ $definition['type'] }}</p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-4">
                                        <input type="hidden" name="sections[{{ $key }}][enabled]" value="0">
                                        <label class="flex items-center gap-2 text-sm font-medium text-neutral-700">
                                            <input
                                                type="checkbox"
                                                name="sections[{{ $key }}][enabled]"
                                                value="1"
                                                @checked(filter_var(old('sections.'.$key.'.enabled', $section['enabled']), FILTER_VALIDATE_BOOLEAN))
                                                class="h-4 w-4 rounded border-neutral-300 text-neutral-900 focus:ring-neutral-900"
                                            >
                                            Enabled
                                        </label>

                                        <label class="flex items-center gap-2 text-sm text-neutral-600">
                                            Order
                                            <input
                                                type="number"
                                                name="sections[{{ $key }}][order]"
                                                value="{{ old('sections.'.$key.'.order', $section['order']) }}"
                                                min="0"
                                                step="1"
                                                data-section-order
                                                class="w-20 rounded-md border border-neutral-300 bg-white px-2 py-1 text-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900"
                                            >
                                        </label>

                                        <div class="flex items-center gap-1">
                                            <button type="button" data-section-move="up" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-neutral-200 text-neutral-600 transition hover:bg-neutral-50" aria-label="Move {{ $definition['label'] }} up">
                                                <x-admin::icon name="fa-solid fa-arrow-up" size="sm" />
                                            </button>
                                            <button type="button" data-section-move="down" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-neutral-200 text-neutral-600 transition hover:bg-neutral-50" aria-label="Move {{ $definition['label'] }} down">
                                                <x-admin::icon name="fa-solid fa-arrow-down" size="sm" />
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid gap-5 p-5 sm:grid-cols-2">
                                    @if ($definition['description'])
                                        <p class="text-sm text-neutral-500 sm:col-span-2">{{ $definition['description'] }}</p>
                                    @endif

                                    @foreach ($definition['fields'] as $fieldName => $field)
                                        <div class="{{ in_array($field['type'], ['textarea', 'repeater'], true) ? 'sm:col-span-2' : '' }}">
                                            @include('themes::admin.themes.customize.partials.field', [
                                                'field' => $field,
                                                'name' => 'sections['.$key.'][content]['.$fieldName.']',
                                                'oldKey' => 'sections.'.$key.'.content.'.$fieldName,
                                                'value' => $section['content'][$fieldName] ?? $field['default'],
                                            ])
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-3 rounded-lg border border-neutral-200 bg-white px-4 py-3">
                    <x-admin::button variant="secondary">
                        <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
                        Save draft
                    </x-admin::button>

                    @can('themes.publish')
                        <x-admin::button form="customize-publish-form">
                            <x-admin::icon name="fa-solid fa-upload" size="sm" />
                            Publish
                        </x-admin::button>
                    @endcan

                    <x-admin::button variant="danger" form="customize-reset-sections-form">
                        <x-admin::icon name="fa-solid fa-arrow-rotate-left" size="sm" />
                        Reset defaults
                    </x-admin::button>

                    <x-admin::button variant="secondary" :href="route('admin.themes.show', $manifest->slug)">
                        <x-admin::icon name="fa-solid fa-xmark" size="sm" />
                        Cancel
                    </x-admin::button>
                </div>
            </form>

            @can('themes.publish')
                <form id="customize-publish-form" method="POST" action="{{ route('admin.themes.customize.publish', $manifest->slug) }}" data-confirm="Publish the draft homepage sections for {{ $manifest->name }}?" class="hidden">
                    @csrf
                </form>
            @endcan

            <form id="customize-reset-sections-form" method="POST" action="{{ route('admin.themes.customize.sections.reset', $manifest->slug) }}" data-confirm="Reset homepage sections draft to schema defaults?" class="hidden">
                @csrf
            </form>
        @endif
    </div>
@endsection
