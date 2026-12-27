@php
    $sections = [
        'Overview' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'ability' => 'dashboard.view', 'icon' => 'fa-solid fa-gauge-high'],
        ],
        'Content' => [
            ['label' => 'Posts', 'route' => 'admin.posts.index', 'pattern' => 'admin.posts.*', 'ability' => 'posts.view', 'icon' => 'fa-solid fa-newspaper'],
            ['label' => 'Pages', 'route' => 'admin.pages.index', 'pattern' => 'admin.pages.*', 'ability' => 'pages.view', 'icon' => 'fa-solid fa-file-lines'],
            ['label' => 'Categories', 'route' => 'admin.categories.index', 'pattern' => 'admin.categories.*', 'ability' => 'categories.view', 'icon' => 'fa-solid fa-folder-tree'],
            ['label' => 'Tags', 'route' => 'admin.tags.index', 'pattern' => 'admin.tags.*', 'ability' => 'tags.view', 'icon' => 'fa-solid fa-tags'],
            ['label' => 'Media', 'route' => 'admin.media.index', 'pattern' => 'admin.media.*', 'ability' => 'media.view', 'icon' => 'fa-solid fa-photo-film'],
        ],
        'Structure' => [
            ['label' => 'Menus', 'route' => 'admin.menus.index', 'pattern' => 'admin.menus.*', 'ability' => 'navigation.view', 'icon' => 'fa-solid fa-bars'],
            ['label' => 'Settings', 'route' => 'admin.settings.edit', 'pattern' => 'admin.settings.*', 'ability' => 'settings.view', 'icon' => 'fa-solid fa-gear'],
            ['label' => 'SEO', 'route' => 'admin.seo.settings', 'pattern' => 'admin.seo.*', 'ability' => 'seo.view', 'icon' => 'fa-solid fa-magnifying-glass-chart'],
        ],
        'Appearance' => [
            ['label' => 'Themes', 'route' => 'admin.themes.index', 'pattern' => 'admin.themes.*', 'ability' => 'themes.view', 'icon' => 'fa-solid fa-palette'],
        ],
        'Management' => [
            ['label' => 'Users', 'route' => 'admin.users.index', 'pattern' => 'admin.users.*', 'ability' => 'users.view', 'icon' => 'fa-solid fa-users'],
            ['label' => 'Roles', 'route' => 'admin.roles.index', 'pattern' => 'admin.roles.*', 'ability' => 'roles.view', 'icon' => 'fa-solid fa-user-shield'],
            ['label' => 'Permissions', 'route' => 'admin.permissions.index', 'pattern' => 'admin.permissions.*', 'ability' => 'roles.view', 'icon' => 'fa-solid fa-key'],
        ],
    ];
@endphp

<aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-neutral-950 text-neutral-300 transition-transform duration-200 lg:translate-x-0">
    <div class="flex h-16 items-center border-b border-white/10 px-5">
        <a href="{{ route('admin.dashboard') }}" class="truncate text-sm font-semibold uppercase tracking-[0.25em] text-white">
            {{ config('app.name') }}
        </a>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
        @foreach ($sections as $section => $items)
            @if (collect($items)->contains(fn ($item) => auth()->user()?->can($item['ability'])))
                <div>
                    <p class="px-3 text-xs font-semibold uppercase tracking-wider text-neutral-500">{{ $section }}</p>

                    <div class="mt-2 space-y-1">
                        @foreach ($items as $item)
                            @can($item['ability'])
                                @php($active = request()->routeIs($item['pattern']))
                                <a href="{{ route($item['route']) }}"
                                   @if ($active) aria-current="page" @endif
                                   class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/30 {{ $active ? 'bg-white text-neutral-950' : 'text-neutral-400 hover:bg-white/5 hover:text-white' }}">
                                    <x-admin::icon :name="$item['icon']" class="transition-colors duration-150" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @endcan
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-3">
        @php($profileActive = request()->routeIs('admin.profile.*'))
        <a href="{{ route('admin.profile.edit') }}"
           @if ($profileActive) aria-current="page" @endif
           class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/30 {{ $profileActive ? 'bg-white text-neutral-950' : 'text-neutral-400 hover:bg-white/5 hover:text-white' }}">
            <x-admin::icon name="fa-solid fa-user" class="transition-colors duration-150" />
            <span class="truncate">My profile</span>
        </a>
    </div>
</aside>
