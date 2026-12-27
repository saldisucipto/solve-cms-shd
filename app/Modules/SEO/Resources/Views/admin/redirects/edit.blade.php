@extends('admin.layouts.app')

@section('title', $redirect->exists ? 'Edit redirect' : 'New redirect')

@section('content')
    <form method="POST" action="{{ $redirect->exists ? route('admin.seo.redirects.update', $redirect) : route('admin.seo.redirects.store') }}" class="max-w-2xl space-y-6">
        @csrf
        @if ($redirect->exists)
            @method('PUT')
        @endif

        <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Redirect details</h2>

            <x-admin::input name="source_path" label="Source path" :value="old('source_path', $redirect->source_path)" placeholder="/old-url" required />
            <x-admin::input name="destination_url" label="Destination URL" :value="old('destination_url', $redirect->destination_url)" placeholder="/new-url atau https://example.com/new" required />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin::select name="status_code" label="Status code" :options="[301 => '301 Permanent', 302 => '302 Temporary']" :selected="old('status_code', $redirect->status_code)" required />
                <div class="space-y-2 pt-7">
                    <input type="hidden" name="is_active" value="0">
                    <x-admin::checkbox name="is_active" value="1" label="Active" :checked="(bool) old('is_active', $redirect->is_active ?? true)" />
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <x-admin::button>
                <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
                Save redirect
            </x-admin::button>
            <x-admin::button variant="secondary" :href="route('admin.seo.redirects.index')">
                <x-admin::icon name="fa-solid fa-xmark" size="sm" />
                Cancel
            </x-admin::button>
        </div>
    </form>
@endsection
