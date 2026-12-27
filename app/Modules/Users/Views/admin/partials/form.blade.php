<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @method($method)

    <div class="space-y-6 rounded-lg border border-neutral-200 bg-white p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-admin::input name="name" label="Name" :value="$user?->name" required />
            <x-admin::input name="email" label="Email" type="email" :value="$user?->email" required />

            <x-admin::input
                name="password"
                :label="$user ? 'New password' : 'Password'"
                type="password"
                :required="$user === null"
                autocomplete="new-password"
            />

            <x-admin::input
                name="password_confirmation"
                label="Confirm password"
                type="password"
                :required="$user === null"
                autocomplete="new-password"
            />
        </div>

        <div class="space-y-2">
            <p class="text-sm font-medium text-neutral-700">Roles</p>

            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($roles as $role)
                    <x-admin::checkbox
                        name="role_ids[]"
                        :value="$role->id"
                        :label="$role->name"
                        :checked="in_array($role->id, old('role_ids', $user?->roles->pluck('id')->all() ?? []))"
                    />
                @endforeach
            </div>

            @error('role_ids')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-2">
            <input type="hidden" name="is_active" value="0">

            <x-admin::checkbox
                name="is_active"
                value="1"
                label="Active account"
                :checked="(bool) old('is_active', $user?->is_active ?? true)"
            />

            @error('is_active')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex items-center gap-3">
        <x-admin::button>
            <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
            Save user
        </x-admin::button>
        <x-admin::button variant="secondary" :href="route('admin.users.index')">
            <x-admin::icon name="fa-solid fa-xmark" size="sm" />
            Cancel
        </x-admin::button>
    </div>
</form>
