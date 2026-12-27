@extends('admin.layouts.app')

@section('title', 'Edit tag')

@section('content')
    @include('taxonomy::admin.tags.partials.form', [
        'action' => route('admin.tags.update', $tag),
        'method' => 'PUT',
        'tag' => $tag,
    ])
@endsection
