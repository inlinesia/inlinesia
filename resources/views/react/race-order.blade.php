@extends('react.layout')

@section('title', 'Urutan lomba — Inlinesia')
@section('description', 'Susunan grup dan babak perlombaan yang sudah dirilis panitia.')
@section('body-class', 'auth-page')
@section('react-page', 'race-order')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactRaceOrderProps) }};
    </script>
@endsection
