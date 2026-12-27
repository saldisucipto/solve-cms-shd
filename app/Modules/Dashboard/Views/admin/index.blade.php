@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $statusClasses = [
            'draft' => 'border border-neutral-300 text-neutral-500',
            'published' => 'bg-neutral-900 text-white',
            'scheduled' => 'border border-neutral-900 text-neutral-900',
        ];

        $statusIcons = [
            'draft' => 'fa-solid fa-file-pen',
            'published' => 'fa-solid fa-circle-check',
            'scheduled' => 'fa-solid fa-clock',
        ];
    @endphp

    <div class="space-y-8">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['label' => 'Total users', 'value' => $total_users, 'icon' => 'fa-solid fa-users'],
                ['label' => 'Active users', 'value' => $active_users, 'icon' => 'fa-solid fa-user-check'],
                ['label' => 'Roles', 'value' => $role_count, 'icon' => 'fa-solid fa-user-shield'],
                ['label' => 'Inactive users', 'value' => $inactive_users, 'icon' => 'fa-solid fa-user-slash'],
                ['label' => 'Posts', 'value' => $post_count, 'icon' => 'fa-solid fa-newspaper'],
                ['label' => 'Published posts', 'value' => $published_post_count, 'icon' => 'fa-solid fa-circle-check'],
                ['label' => 'Pages', 'value' => $page_count, 'icon' => 'fa-solid fa-file-lines'],
                ['label' => 'Media files', 'value' => $media_count, 'icon' => 'fa-solid fa-photo-film'],
            ] as $card)
                <div class="flex items-start justify-between gap-3 rounded-lg border border-neutral-200 bg-white p-5">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">{{ $card['label'] }}</p>
                        <p class="mt-3 text-3xl font-semibold tracking-tight">{{ $card['value'] }}</p>
                    </div>
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-neutral-100 text-neutral-500">
                        <x-admin::icon :name="$card['icon']" />
                    </span>
                </div>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @can('posts.create')
                <x-admin::button :href="route('admin.posts.create')">
                    <x-admin::icon name="fa-solid fa-plus" size="sm" />
                    New post
                </x-admin::button>
            @endcan

            @can('pages.create')
                <x-admin::button variant="secondary" :href="route('admin.pages.create')">
                    <x-admin::icon name="fa-solid fa-plus" size="sm" />
                    New page
                </x-admin::button>
            @endcan

            @can('media.upload')
                <x-admin::button variant="secondary" :href="route('admin.media.index')">
                    <x-admin::icon name="fa-solid fa-cloud-arrow-up" size="sm" />
                    Upload media
                </x-admin::button>
            @endcan

            @can('users.create')
                <x-admin::button variant="secondary" :href="route('admin.users.create')">
                    <x-admin::icon name="fa-solid fa-plus" size="sm" />
                    New user
                </x-admin::button>
            @endcan
        </div>

        <div class="grid gap-8 xl:grid-cols-2">
            <section class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold tracking-tight">Recent posts</h2>

                    @can('posts.view')
                        <a href="{{ route('admin.posts.index') }}" class="text-sm font-medium text-neutral-600 underline-offset-4 hover:text-neutral-950 hover:underline">
                            View all
                        </a>
                    @endcan
                </div>

                <x-admin::table>
                    <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-4 py-3">Title</th>
                            <th class="px-4 py-3">Author</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @forelse ($recent_posts as $post)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $post->title }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ $post->user?->name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium {{ $statusClasses[$post->status] ?? '' }}">
                                        <x-admin::icon :name="$statusIcons[$post->status] ?? 'fa-solid fa-file-pen'" size="xs" />
                                        {{ ucfirst($post->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-neutral-500">No posts yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-admin::table>
            </section>

            <section class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold tracking-tight">Recent users</h2>

                    @can('users.view')
                        <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-neutral-600 underline-offset-4 hover:text-neutral-950 hover:underline">
                            View all
                        </a>
                    @endcan
                </div>

                <x-admin::table>
                    <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @forelse ($recent_users as $user)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ $user->email }}</td>
                                <td class="px-4 py-3">
                                    @if ($user->is_active)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">
                                            <x-admin::icon name="fa-regular fa-circle-check" size="xs" />
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full border border-neutral-300 px-2 py-0.5 text-xs font-medium text-neutral-500">
                                            <x-admin::icon name="fa-regular fa-circle-xmark" size="xs" />
                                            Inactive
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-neutral-500">No users yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-admin::table>
            </section>
        </div>
    </div>
@endsection
