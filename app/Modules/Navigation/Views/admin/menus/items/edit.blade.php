@extends('admin.layouts.app')

@section('title', 'Edit menu item')

@section('content')
    <form method="POST" action="{{ route('admin.menus.items.update', [$menu, $item]) }}" class="max-w-2xl space-y-6">
        @csrf
        @method('PUT')

        <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
            <x-admin::input name="label" label="Label" :value="$item->label" required />
            <x-admin::select name="type" label="Type" :options="['internal' => 'Internal', 'external' => 'External']" :selected="$item->type" required />
            <x-admin::input name="url" label="URL" :value="$item->url" required />
        </div>

        <div class="flex items-center gap-3">
            <x-admin::button>
                <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
                Save item
            </x-admin::button>
            <x-admin::button variant="secondary" :href="route('admin.menus.edit', $menu)">
                <x-admin::icon name="fa-solid fa-xmark" size="sm" />
                Cancel
            </x-admin::button>
        </div>
    </form>
@endsection
