@extends('layouts.public')

@section('title', 'Daftar peserta belum dirilis — '.$event->name)
@section('description', 'Daftar peserta kejuaraan '.$event->name.' belum dirilis oleh panitia.')
@section('body-class', 'auth-page public-roster-page')

@section('content')
<main class="profile-page event-registration-management">
    <header class="event-registration-heading">
        <div>
            <span class="account-eyebrow">DAFTAR PESERTA</span>
            <h1>Daftar peserta belum dirilis</h1>
            <p>{{ $event->name }} · {{ $event->start_date->format('d/m/Y') }}–{{ $event->end_date->format('d/m/Y') }} · {{ $event->venue }}</p>
        </div>
        <div class="event-registration-heading-actions no-print">
            <a class="account-edit-link" href="{{ route('guest.dashboard') }}">Kembali ke dasbor</a>
        </div>
    </header>

    <section class="account-table-card event-roster-table-card" aria-label="Daftar peserta belum dirilis">
        <div class="listing-empty-state">
            <span aria-hidden="true">⋯</span>
            <h3>Belum dirilis</h3>
            <p>Pemilik event belum merilis daftar peserta ke akun terverifikasi. Silakan kembali lagi nanti atau hubungi panitia kejuaraan.</p>
        </div>
    </section>
</main>
@endsection
