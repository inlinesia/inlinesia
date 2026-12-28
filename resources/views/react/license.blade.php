@extends('react.layout')

@section('title', 'Lisensi & Harga — Inlinesia')
@section('description', 'Ketentuan lisensi penggunaan dan pilihan harga Inlinesia, platform pengelolaan event sepatu roda.')
@section('body-class', 'public-license')
@section('react-page', 'license')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactLicenseProps) }};
    </script>
@endsection
