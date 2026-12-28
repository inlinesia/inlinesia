@extends('react.layout')

@section('title', 'Masuk — Inlinesia')
@section('description', 'Masuk ke akun Inlinesia Anda.')
@section('body-class', 'auth-page')
@section('react-page', 'login')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactLoginProps) }};
    </script>
@endsection
