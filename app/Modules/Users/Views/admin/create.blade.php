@extends('admin.layouts.app')

@section('title', 'Create user')

@section('content')
    @include('users::admin.partials.form', [
        'action' => route('admin.users.store'),
        'method' => 'POST',
        'user' => null,
        'roles' => $roles,
    ])
@endsection
