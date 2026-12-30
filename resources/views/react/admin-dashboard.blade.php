@extends('react.admin-layout')

@section('title', 'Panel Event — Inlinesia')
@section('section', 'Beranda')
@section('react-page', 'admin-dashboard')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactAdminDashboardProps) }};
    </script>
@endsection
