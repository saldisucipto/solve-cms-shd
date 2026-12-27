@if (session('status'))
    <div class="container flash-wrap">
        <div class="alert alert--success" role="status">{{ session('status') }}</div>
    </div>
@endif

@if ($errors->any())
    <div class="container flash-wrap">
        <div class="alert alert--error" role="alert">
            <strong>Mohon periksa kembali data yang dikirim.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
