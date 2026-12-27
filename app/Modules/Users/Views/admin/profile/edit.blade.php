@extends('admin.layouts.app')

@section('title', 'My profile')

@section('content')
    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-base font-semibold tracking-tight">Profile information</h2>
                <p class="mt-1 text-sm text-neutral-500">Update your account name and email address.</p>
            </div>

            <x-admin::input name="name" label="Name" :value="$user->name" required />
            <x-admin::input name="email" label="Email" type="email" :value="$user->email" required />

            <x-admin::button>
                <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
                Save profile
            </x-admin::button>
        </form>

        <form method="POST" action="{{ route('admin.profile.password') }}" class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-base font-semibold tracking-tight">Change password</h2>
                <p class="mt-1 text-sm text-neutral-500">Use at least eight characters for the new password.</p>
            </div>

            <x-admin::input name="current_password" label="Current password" type="password" required autocomplete="current-password" />
            <x-admin::input name="password" label="New password" type="password" required autocomplete="new-password" />
            <x-admin::input name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />

            <x-admin::button>
                <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
                Update password
            </x-admin::button>
        </form>
    </div>
@endsection
