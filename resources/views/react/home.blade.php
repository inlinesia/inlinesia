@extends('react.layout')

@section('title', 'Inlinesia — Indonesia Inline Skate Events')
@section('description', 'Jelajahi kejuaraan inline skate, daftarkan atlet, dan kelola event sepatu roda melalui Inlinesia.')
@section('body-class', 'public-home')
@section('react-page', 'home')

@section('react-props')
    <script>
        window.inlinesiaReactPageProps = {{ Illuminate\Support\Js::from(array_merge($reactHomeProps, ['inlinesiaWhatsappUrl' => $inlinesiaWhatsappUrl])) }};
    </script>
@endsection
