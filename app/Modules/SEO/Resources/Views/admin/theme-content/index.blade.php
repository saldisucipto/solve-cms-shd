@extends('admin.layouts.app')

@section('title', 'Theme Content SEO')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Theme Content SEO</h2>
                <p class="mt-1 text-sm text-neutral-500">Kelola metadata SEO untuk services dan industries yang didefinisikan pada theme aktif.</p>
            </div>
            <x-admin::button variant="secondary" :href="route('admin.seo.settings')">
                <x-admin::icon name="fa-solid fa-arrow-left" size="sm" />
                SEO Settings
            </x-admin::button>
        </div>

        @foreach (['Services' => $services, 'Industries' => $industries] as $label => $items)
            <section class="space-y-3">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">{{ $label }}</h3>
                <x-admin::table>
                    <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-4 py-3">Title</th>
                            <th class="px-4 py-3">Slug</th>
                            <th class="px-4 py-3">SEO Title</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @forelse ($items as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $item['title'] ?? $item['slug'] }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-neutral-600">{{ $item['slug'] }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ $item['seo_record']?->title ?: '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.seo.theme-content.edit', [$label === 'Services' ? 'services' : 'industries', $item['slug']]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 hover:text-neutral-950">
                                        <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                        Edit SEO
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-neutral-500">No {{ strtolower($label) }} found in the active theme settings.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-admin::table>
            </section>
        @endforeach
    </div>
@endsection
