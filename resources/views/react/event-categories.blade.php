@extends('react.layout')

@section('title', 'Atur KU (Kelompok Usia) — Inlinesia')
@section('description', 'Ringkasan aturan KU (Kelompok Usia) kejuaraan Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'event-categories')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactEventCategoriesProps) }};
    </script>
@endsection
