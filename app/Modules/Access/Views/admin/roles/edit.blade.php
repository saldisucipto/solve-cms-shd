@extends('admin.layouts.app')

@section('title', 'Edit role')

@section('content')
    @include('access::admin.roles.partials.form', [
        'action' => route('admin.roles.update', $role),
        'method' => 'PUT',
        'role' => $role,
        'groups' => $groups,
    ])
@endsection
