@extends('admin.layouts.app')

@section('title', 'Create menu')

@section('content')
    @include('navigation::admin.menus.partials.form', [
        'action' => route('admin.menus.store'),
        'method' => 'POST',
        'menu' => $menu,
    ])
@endsection
