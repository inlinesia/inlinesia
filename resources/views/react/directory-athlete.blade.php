@extends('react.layout')

@section('title', 'Daftar peserta — Inlinesia')
@section('description', 'Daftarkan atlet ke direktori Inlinesia tanpa harus ada lomba yang sedang dibuka.')
@section('body-class', 'auth-page')
@section('react-page', 'directory-athlete')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactDirectoryAthleteProps) }};
    </script>
@endsection
