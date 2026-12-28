@extends('react.layout')

@section('title', 'Dasbor Peserta — Inlinesia')
@section('description', 'Pantau pendaftaran Anda dan kelola event di Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'guest-dashboard')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactGuestDashboardProps) }};
    </script>
@endsection
