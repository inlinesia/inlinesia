@extends('react.layout')

@section('title', 'Hari lomba — Inlinesia')
@section('description', 'Jalankan perlombaan dari susunan yang sudah dirilis.')
@section('body-class', 'auth-page')
@section('react-page', 'event-race-day')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactEventRaceDayProps) }};
    </script>
@endsection
