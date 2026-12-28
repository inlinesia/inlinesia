@extends('react.layout')

@section('title', 'Ubah data club — Inlinesia')
@section('description', 'Perbarui data dan kontak klub di direktori Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'directory-club-edit')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactDirectoryClubEditProps) }};
    </script>
@endsection
