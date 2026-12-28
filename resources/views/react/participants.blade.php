@extends('react.layout')

@section('title', 'Peserta — Inlinesia')
@section('description', 'Daftar peserta kejuaraan Inlinesia.')
@section('body-class', 'auth-page public-roster-page')
@section('react-page', 'participants')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactParticipantsProps) }};
    </script>
@endsection
