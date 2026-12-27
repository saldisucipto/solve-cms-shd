@extends('admin.layouts.app')

@section('title', 'Create post')

@section('content')
    @include('content::admin.posts.partials.form', [
        'action' => route('admin.posts.store'),
        'method' => 'POST',
        'post' => $post,
        'categories' => $categories,
        'tags' => $tags,
    ])
@endsection
