@extends('admin.layouts.app')

@section('title', 'Create role')

@section('content')
    @include('access::admin.roles.partials.form', [
        'action' => route('admin.roles.store'),
        'method' => 'POST',
        'role' => $role,
        'groups' => $groups,
    ])
@endsection
