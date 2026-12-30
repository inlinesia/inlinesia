@extends('react.admin-layout')

@section('title', 'Pengajuan Event — Inlinesia')
@section('section', 'Pengajuan event')
@section('react-page', 'admin-event-submissions')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactAdminEventSubmissionsProps) }};
    </script>
@endsection
