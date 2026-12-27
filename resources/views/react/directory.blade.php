@extends('react.layout')

@section('title', 'Direktori klub dan peserta — Inlinesia')
@section('description', 'Daftar klub inline skate dan peserta yang sudah tercatat di Inlinesia.')
@section('body-class', 'public-directory')
@section('react-page', 'directory')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactDirectoryProps) }};
    </script>
@endsection
