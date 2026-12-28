@extends('react.layout')

@section('title', 'Daftar Peserta — Inlinesia')
@section('description', 'Daftarkan peserta kejuaraan inline skate melalui Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'event-registration')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactEventRegistrationProps) }};
    </script>
@endsection
