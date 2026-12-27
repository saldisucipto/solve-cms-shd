@extends('theme::layouts.app')

@section('content')
    @foreach (theme_sections() as $section)
        @includeIf('theme::sections.'.$section['type'], ['section' => $section])
    @endforeach
@endsection
