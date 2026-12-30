@extends('react.admin-layout')

@section('title', 'Kelola Akun — Inlinesia')
@section('section', 'Kelola akun')
@section('react-page', 'admin-accounts')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactAdminAccountsProps) }};
    </script>
@endsection
