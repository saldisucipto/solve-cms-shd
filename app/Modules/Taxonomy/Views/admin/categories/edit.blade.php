@extends('admin.layouts.app')

@section('title', 'Edit category')

@section('content')
    @include('taxonomy::admin.categories.partials.form', [
        'action' => route('admin.categories.update', $category),
        'method' => 'PUT',
        'category' => $category,
    ])
@endsection
