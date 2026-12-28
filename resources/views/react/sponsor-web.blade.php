@extends('react.layout')

@section('title', 'Sponsor Website — Inlinesia')
@section('description', 'Ajukan kerja sama sponsor website Inlinesia dengan paket banner atau sponsor utama dan tarif transparan per bulan.')
@section('body-class', 'auth-page')
@section('react-page', 'sponsor-web')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactSponsorWebProps) }};
    </script>
@endsection
