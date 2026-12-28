@extends('react.layout')

@section('title', 'Keuangan event — Inlinesia')
@section('description', 'Ringkasan pemasukan dan pengeluaran kejuaraan Inlinesia.')
@section('body-class', 'auth-page')
@section('react-page', 'event-finance')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactEventFinanceProps) }};
    </script>
@endsection
