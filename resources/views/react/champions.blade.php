@extends('react.layout')

@section('title', 'Histori Juara — Inlinesia')
@section('description', 'Arsip juara kejuaraan sepatu roda yang diumumkan dari hasil lomba di Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'champions')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactChampionsProps) }};
    </script>
@endsection
