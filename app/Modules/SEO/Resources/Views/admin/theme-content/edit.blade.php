@extends('admin.layouts.app')

@section('title', 'Edit Theme Content SEO')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('admin.seo.theme-content.index') }}" class="text-sm font-medium text-neutral-600 hover:text-neutral-950">&larr; Theme Content SEO</a>
                <h2 class="mt-2 text-xl font-semibold tracking-tight">{{ $item['title'] ?? $slug }}</h2>
                <p class="mt-1 font-mono text-xs text-neutral-500">{{ $subjectType }} &middot; {{ $slug }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.seo.theme-content.update') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="subject_type" value="{{ $subjectType }}">
            <input type="hidden" name="subject_id" value="{{ $slug }}">
            <input type="hidden" name="slug" value="{{ $slug }}">

            @include('seo::admin.partials.panel', [
                'seoRecord' => $seoRecord,
                'subject' => $subject,
                'seoPathPrefix' => $seoPathPrefix,
            ])

            <div class="flex items-center gap-3">
                <x-admin::button>
                    <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
                    Save SEO
                </x-admin::button>
                <x-admin::button variant="secondary" :href="route('admin.seo.theme-content.index')">
                    <x-admin::icon name="fa-solid fa-xmark" size="sm" />
                    Cancel
                </x-admin::button>
            </div>
        </form>
    </div>
@endsection
