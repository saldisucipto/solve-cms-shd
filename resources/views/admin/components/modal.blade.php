@props(['id', 'title' => null])

<div id="{{ $id }}" data-modal class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-neutral-950/50" data-modal-close></div>

    <div class="relative flex min-h-screen items-center justify-center p-4">
        <div class="w-full max-w-lg rounded-lg border border-neutral-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
                <h2 class="text-base font-semibold tracking-tight">{{ $title }}</h2>
                <button type="button" data-modal-close class="text-xl leading-none text-neutral-500 hover:text-neutral-900" aria-label="Close">&times;</button>
            </div>

            <div class="px-5 py-4">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="border-t border-neutral-200 px-5 py-4">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
