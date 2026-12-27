@if (session('status'))
    <div class="mb-6">
        <x-admin::alert type="success" :message="session('status')" />
    </div>
@endif

@if ($errors->any())
    <div class="mb-6">
        <x-admin::alert type="error" :message="$errors->first()" />
    </div>
@endif
