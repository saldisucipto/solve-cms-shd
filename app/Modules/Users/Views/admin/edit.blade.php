@extends('admin.layouts.app')

@section('title', 'Edit user')

@section('content')
    @include('users::admin.partials.form', [
        'action' => route('admin.users.update', $user),
        'method' => 'PUT',
        'user' => $user,
        'roles' => $roles,
    ])
@endsection
