@extends('react.admin-layout')

@section('title', 'Setting — Inlinesia')
@section('section', 'Setting')
@section('react-page', 'admin-theme')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactAdminThemeProps) }};
    </script>
@endsection
