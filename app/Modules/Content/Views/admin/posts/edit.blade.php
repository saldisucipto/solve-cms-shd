@extends('admin.layouts.app')

@section('title', 'Edit post')

@section('content')
    @include('content::admin.posts.partials.form', [
        'action' => route('admin.posts.update', $post),
        'method' => 'PUT',
        'post' => $post,
        'categories' => $categories,
        'tags' => $tags,
    ])
@endsection
