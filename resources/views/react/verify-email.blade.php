@extends('react.layout')

@section('title', 'Verifikasi Email — Inlinesia')
@section('description', 'Verifikasi alamat email akun Inlinesia Anda.')
@section('body-class', 'auth-page')
@section('react-page', 'verify-email')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactVerifyEmailProps) }};
    </script>
@endsection
