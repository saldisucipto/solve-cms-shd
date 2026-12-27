@extends('admin.layouts.app')

@section('title', 'Create category')

@section('content')
    @include('taxonomy::admin.categories.partials.form', [
        'action' => route('admin.categories.store'),
        'method' => 'POST',
        'category' => $category,
    ])
@endsection
