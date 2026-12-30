@extends('react.admin-layout')

@section('title', 'Sponsor — Inlinesia')
@section('section', 'Sponsor')
@section('react-page', 'admin-sponsors')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactAdminSponsorsProps) }};
    </script>
@endsection
