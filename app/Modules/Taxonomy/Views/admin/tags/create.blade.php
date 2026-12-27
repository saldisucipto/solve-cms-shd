@extends('admin.layouts.app')

@section('title', 'Create tag')

@section('content')
    @include('taxonomy::admin.tags.partials.form', [
        'action' => route('admin.tags.store'),
        'method' => 'POST',
        'tag' => $tag,
    ])
@endsection
