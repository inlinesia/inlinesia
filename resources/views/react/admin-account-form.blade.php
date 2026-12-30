@extends('react.admin-layout')

@section('title', ($reactAdminAccountFormProps['isEditing'] ? 'Edit Akun' : 'Buat Akun') . ' — Inlinesia')
@section('section', $reactAdminAccountFormProps['isEditing'] ? 'Edit akun' : 'Buat akun')
@section('react-page', 'admin-account-form')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactAdminAccountFormProps) }};
    </script>
@endsection
