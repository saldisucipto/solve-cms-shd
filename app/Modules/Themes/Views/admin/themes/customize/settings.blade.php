@extends('admin.layouts.app')

@section('title', 'Theme settings')

@section('content')
    @php
        $groups = $schema->settings->groups();
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('admin.themes.show', $manifest->slug) }}" class="text-sm font-medium text-neutral-600 underline-offset-4 hover:text-neutral-950 hover:underline">&larr; {{ $manifest->name }}</a>
                <h2 class="mt-2 text-xl font-semibold tracking-tight">Theme settings</h2>
                <p class="mt-1 text-sm text-neutral-500">Editing the draft for <span class="font-mono">{{ $manifest->slug }}</span>. Publish to apply the draft to the public website.</p>
            </div>

            <x-admin::button variant="secondary" :href="route('admin.themes.customize.sections', $manifest->slug)">
                <x-admin::icon name="fa-solid fa-layer-group" size="sm" />
                Homepage sections
            </x-admin::button>
        </div>

        @if ($groups === [])
            <p class="rounded-lg border border-dashed border-neutral-300 bg-white px-4 py-10 text-center text-sm text-neutral-500">
                This theme does not declare theme settings.
            </p>
        @else
            <nav class="flex flex-wrap gap-2">
                @foreach ($groups as $groupKey => $group)
                    <a href="#group-{{ $groupKey }}" class="inline-flex items-center rounded-md border border-neutral-200 bg-white px-3 py-1.5 text-sm font-medium text-neutral-600 hover:text-neutral-950">
                        {{ $group['label'] }}
                    </a>
                @endforeach
            </nav>

            <form method="POST" action="{{ route('admin.themes.customize.settings', $manifest->slug) }}" class="space-y-6">
                @csrf
                @method('PUT')

                @foreach ($groups as $groupKey => $group)
                    <section id="group-{{ $groupKey }}" class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                        <div>
                            <h3 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">{{ $group['label'] }}</h3>

                            @if ($group['description'])
                                <p class="mt-1 text-sm text-neutral-500">{{ $group['description'] }}</p>
                            @endif
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            @foreach ($group['fields'] as $fieldName => $field)
                                <div class="{{ in_array($field['type'], ['textarea', 'repeater'], true) ? 'sm:col-span-2' : '' }}">
                                    @include('themes::admin.themes.customize.partials.field', [
                                        'field' => $field,
                                        'name' => 'settings['.$groupKey.']['.$fieldName.']',
                                        'oldKey' => 'settings.'.$groupKey.'.'.$fieldName,
                                        'value' => $values[$groupKey][$fieldName] ?? $field['default'],
                                    ])
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach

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

                    <x-admin::button variant="danger" form="customize-reset-settings-form">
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
                <form id="customize-publish-form" method="POST" action="{{ route('admin.themes.customize.publish', $manifest->slug) }}" data-confirm="Publish the draft customization for {{ $manifest->name }}?" class="hidden">
                    @csrf
                </form>
            @endcan

            <form id="customize-reset-settings-form" method="POST" action="{{ route('admin.themes.customize.settings.reset', $manifest->slug) }}" data-confirm="Reset settings draft to schema defaults?" class="hidden">
                @csrf
            </form>
        @endif
    </div>
@endsection
