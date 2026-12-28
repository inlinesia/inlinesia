@extends('react.layout')

@section('title', 'Peserta — Inlinesia')
@section('description', 'Daftar peserta kejuaraan Inlinesia belum dirilis.')
@section('body-class', 'auth-page public-roster-page')
@section('react-page', 'participants-notice')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactParticipantsNoticeProps) }};
    </script>
@endsection
