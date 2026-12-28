@extends('react.layout')

@section('title', 'Daftar club — Inlinesia')
@section('description', 'Daftarkan klub inline skate ke direktori Inlinesia agar bisa ditemukan calon atlet.')
@section('body-class', 'auth-page')
@section('react-page', 'directory-club')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactDirectoryClubProps) }};
    </script>
@endsection
