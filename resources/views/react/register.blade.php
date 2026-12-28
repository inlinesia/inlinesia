@extends('react.layout')

@section('title', 'Buat Akun — Inlinesia')
@section('description', 'Buat akun Inlinesia sebagai pengelola klub, individu, atau perwakilan pemerintah.')
@section('body-class', 'auth-page')
@section('react-page', 'register')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactRegisterProps) }};
    </script>
@endsection
