@extends('react.admin-layout')

@section('title', 'Cetak sertifikat/piagam — Inlinesia')
@section('section', 'Cetak sertifikat/piagam')
@section('react-page', 'admin-certificates')

@push('styles')
    @vite('resources/css/certificate.css')
@endpush

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactAdminCertificatesProps) }};
    </script>
@endsection
