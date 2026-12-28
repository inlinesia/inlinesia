@extends('react.layout')

@section('title', 'Sponsor Event — Inlinesia')
@section('description', 'Ajukan kerja sama sponsor event sepatu roda di Inlinesia dengan paket logo event atau sponsor utama event.')
@section('body-class', 'auth-page')
@section('react-page', 'sponsor-event')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from($reactSponsorEventProps) }};
    </script>
@endsection
