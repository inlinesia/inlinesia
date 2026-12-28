@extends('react.layout')

@section('title', 'Bagan Turnamen — Inlinesia')
@section('description', 'Bagan turnamen kejuaraan inline skate Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'event-race-bracket')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactEventRaceBracketProps) }};
    </script>
@endsection
