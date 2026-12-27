@extends('admin.layouts.auth')

@section('title', 'Sign in')

@section('content')
    <div class="rounded-lg border border-neutral-200 bg-white p-8">
        <div class="mb-8">
            <p class="text-xs font-semibold uppercase tracking-[0.25em] text-neutral-500">{{ config('app.name') }}</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight">Administration</h1>
            <p class="mt-1 text-sm text-neutral-500">Sign in to manage the website.</p>
        </div>

        <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5">
            @csrf

            <x-admin::input name="email" label="Email" type="email" required autocomplete="username" autofocus />
            <x-admin::input name="password" label="Password" type="password" required autocomplete="current-password" />

            <x-admin::checkbox name="remember" value="1" label="Remember me" :checked="(bool) old('remember')" />

            <x-admin::button class="w-full" type="submit">Sign in</x-admin::button>
        </form>
    </div>
@endsection
