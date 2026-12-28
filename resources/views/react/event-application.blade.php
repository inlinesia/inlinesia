@extends('react.layout')

@section('title', 'Ajukan Event — Inlinesia')
@section('description', 'Ajukan informasi lengkap event sepatu roda untuk ditinjau Admin Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'event-application')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactEventApplicationProps) }};
    </script>
@endsection
