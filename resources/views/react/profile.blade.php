@extends('react.layout')

@section('title', 'Profil Saya — Inlinesia')
@section('description', 'Kelola profil akun Inlinesia Anda.')
@section('body-class', 'auth-page')
@section('react-page', 'profile')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactProfileProps) }};
    </script>
@endsection
