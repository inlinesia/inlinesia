@extends('react.layout')

@section('title', 'File event — Inlinesia')
@section('description', 'Lihat dan unduh berkas event Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'event-files')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactEventFilesProps) }};
    </script>
@endsection
