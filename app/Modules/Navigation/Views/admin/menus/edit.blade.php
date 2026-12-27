@extends('admin.layouts.app')

@section('title', 'Edit menu')

@section('content')
    <div class="space-y-8">
        @include('navigation::admin.menus.partials.form', [
            'action' => route('admin.menus.update', $menu),
            'method' => 'PUT',
            'menu' => $menu,
        ])

        <section class="space-y-4">
            <h2 class="text-base font-semibold tracking-tight">Menu items</h2>

            <x-admin::table>
                <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Label</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">URL</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($menu->items as $item)
                        <tr>
                            <td class="px-4 py-3 text-neutral-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-medium">{{ $item->label }}</td>
                            <td class="px-4 py-3 text-neutral-600">{{ ucfirst($item->type) }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-neutral-600">{{ $item->url }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-3">
                                    @if (! $loop->first)
                                        <form method="POST" action="{{ route('admin.menus.items.move', [$menu, $item, 'up']) }}">
                                            @csrf
                                            <button type="submit" class="text-sm font-medium text-neutral-500 hover:text-neutral-950" aria-label="Move {{ $item->label }} up">&uarr;</button>
                                        </form>
                                    @endif

                                    @if (! $loop->last)
                                        <form method="POST" action="{{ route('admin.menus.items.move', [$menu, $item, 'down']) }}">
                                            @csrf
                                            <button type="submit" class="text-sm font-medium text-neutral-500 hover:text-neutral-950" aria-label="Move {{ $item->label }} down">&darr;</button>
                                        </form>
                                    @endif

                                    <a href="{{ route('admin.menus.items.edit', [$menu, $item]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                        <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('admin.menus.items.destroy', [$menu, $item]) }}" data-confirm="Remove “{{ $item->label }}” from this menu?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-medium text-red-600 underline-offset-4 hover:underline">
                                            <x-admin::icon name="fa-solid fa-trash" size="sm" />
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-neutral-500">No items yet. Add the first item below.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-admin::table>

            <form method="POST" action="{{ route('admin.menus.items.store', $menu) }}" class="space-y-4 rounded-lg border border-neutral-200 bg-white p-6">
                @csrf

                <h3 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Add item</h3>

                <div class="grid gap-4 sm:grid-cols-3">
                    <x-admin::input name="label" label="Label" required />
                    <x-admin::select name="type" label="Type" :options="['internal' => 'Internal', 'external' => 'External']" selected="internal" required />
                    <x-admin::input name="url" label="URL" placeholder="/about or https://example.com" required />
                </div>

                <x-admin::button>
                    <x-admin::icon name="fa-solid fa-plus" size="sm" />
                    Add item
                </x-admin::button>
            </form>
        </section>
    </div>
@endsection
