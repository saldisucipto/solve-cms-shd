<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @method($method)

    <div class="space-y-6 rounded-lg border border-neutral-200 bg-white p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-admin::input name="name" label="Name" :value="$role->name" required />
            <x-admin::input name="slug" label="Slug" :value="$role->slug" />
        </div>

        <div class="space-y-1.5">
            <label for="role-description" class="block text-sm font-medium text-neutral-700">Description</label>
            <textarea
                id="role-description"
                name="description"
                rows="3"
                class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900"
            >{{ old('description', $role->description) }}</textarea>

            @error('description')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-4">
            <p class="text-sm font-medium text-neutral-700">Permissions</p>

            @foreach ($groups as $group => $permissions)
                <div class="rounded-md border border-neutral-200 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">{{ $group }}</p>

                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($permissions as $permission)
                            <x-admin::checkbox
                                name="permissions[]"
                                :value="$permission->id"
                                :label="$permission->name"
                                :checked="in_array($permission->id, old('permissions', $role->permissions->pluck('id')->all()))"
                            />
                        @endforeach
                    </div>
                </div>
            @endforeach

            @error('permissions')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex items-center gap-3">
        <x-admin::button>
            <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
            Save role
        </x-admin::button>
        <x-admin::button variant="secondary" :href="route('admin.roles.index')">
            <x-admin::icon name="fa-solid fa-xmark" size="sm" />
            Cancel
        </x-admin::button>
    </div>
</form>
