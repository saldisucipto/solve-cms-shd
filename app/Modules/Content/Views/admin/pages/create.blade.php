@extends('admin.layouts.app')

@section('title', 'Create page')

@section('content')
    @include('content::admin.pages.partials.form', [
        'action' => route('admin.pages.store'),
        'method' => 'POST',
        'page' => $page,
        'templates' => $templates,
    ])
@endsection
