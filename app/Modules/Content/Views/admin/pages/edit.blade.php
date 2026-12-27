@extends('admin.layouts.app')

@section('title', 'Edit page')

@section('content')
    @include('content::admin.pages.partials.form', [
        'action' => route('admin.pages.update', $page),
        'method' => 'PUT',
        'page' => $page,
        'templates' => $templates,
    ])
@endsection
