<header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-neutral-200 bg-white px-4 sm:px-6 lg:px-8">
    <div class="flex min-w-0 items-center gap-3">
        <button type="button" data-sidebar-toggle class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-neutral-200 text-neutral-600 hover:bg-neutral-50 lg:hidden" aria-label="Toggle navigation">
            <x-admin::icon name="fa-solid fa-bars" size="lg" />
        </button>

        <h1 class="truncate text-lg font-semibold tracking-tight">{{ $slot }}</h1>
    </div>

    <div class="flex items-center gap-4">
        <div class="hidden text-right sm:block">
            <p class="text-sm font-medium text-neutral-900">{{ auth()->user()->name }}</p>
            <p class="text-xs text-neutral-500">{{ auth()->user()->email }}</p>
        </div>

        <a href="{{ route('admin.profile.edit') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-600 underline-offset-4 hover:text-neutral-950 hover:underline">
            <x-admin::icon name="fa-solid fa-user" size="sm" />
            Profile
        </a>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <x-admin::button variant="secondary" type="submit">
                <x-admin::icon name="fa-solid fa-right-from-bracket" size="sm" />
                Sign out
            </x-admin::button>
        </form>
    </div>
</header>
