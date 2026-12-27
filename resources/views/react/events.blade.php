@extends('react.layout')

@section('title', 'Daftar Kejuaraan — Inlinesia')
@section('description', 'Jelajahi kejuaraan sepatu roda yang telah disetujui.')
@section('body-class', 'public-home event-listing-page')
@section('react-page', 'events')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactEventsProps) }};
    </script>
@endsection
