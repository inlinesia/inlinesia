@extends('react.layout')

@section('title', 'Denah event — Inlinesia')
@section('description', 'Atur denah venue dan bagikan kepada peserta kejuaraan Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'event-floor-plan')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactEventFloorPlanProps) }};
    </script>
@endsection
