@extends('layouts.public')

@section('title', 'Bagan Turnamen — '.$event->name)
@section('section', 'Kelola event')
@section('description', 'Bagan turnamen '.$category.' · '.$race.' · '.$event->name.'.')
@section('body-class', 'auth-page')

@push('styles')
<style>
    /* Kartu bagan turnamen: lima kolom tahap berjajar ke kanan.
       Setiap atlet pada kolom penyisihan dibungkus kotak berisi BIB + nama. */
    .tournament-bracket-page {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 1rem;
    }

    .bracket-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e2e8f0;
    }

    .bracket-header h1 {
        font-size: 1.5rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    .bracket-subtitle {
        color: #64748b;
        font-size: 0.875rem;
        margin-top: 0.25rem;
    }

    .bracket-tabs {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
        overflow-x: auto;
        padding-bottom: 0.5rem;
    }

    .bracket-tab {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        background: #ffffff;
        color: #475569;
        font-size: 0.875rem;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
    }

    .bracket-tab.is-active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
    }

    .bracket-note {
        margin: 0 0 1rem;
        color: #64748b;
        font-size: 0.8rem;
        line-height: 1.6;
    }

    .tournament-bracket {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 24px;
        min-width: max-content;
        overflow-x: auto;
        padding: 1rem 0;
    }

    .bracket-column {
        display: flex;
        flex-direction: column;
        width: 220px;
        flex-shrink: 0;
    }

    .bracket-column-header {
        border: 1.5px solid #1e293b;
        border-radius: 6px;
        background: #f8fafc;
        padding: 6px 10px;
        text-align: center;
        width: 100%;
        margin-bottom: 12px;
        box-sizing: border-box;
    }

    .bracket-column-header .label {
        font-size: 0.8rem;
        font-weight: 700;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        display: block;
    }

    .bracket-column-header .subtitle {
        font-size: 0.65rem;
        color: #64748b;
        margin-top: 2px;
        display: block;
        font-weight: 600;
    }

    .bracket-column-header.is-unused {
        border-style: dashed;
        border-color: #94a3b8;
        background: #f1f5f9;
    }

    .bracket-column-header.is-unused .label,
    .bracket-column-header.is-unused .subtitle {
        color: #94a3b8;
    }

    .bracket-names {
        display: flex;
        flex-direction: column;
        gap: 6px;
        width: 100%;
    }

    .bracket-name {
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1.5px solid #1e293b;
        border-radius: 6px;
        background: #ffffff;
        padding: 7px 9px;
        font-size: 0.85rem;
        font-weight: 500;
        color: #0f172a;
        width: 100%;
        box-sizing: border-box;
    }

    .bracket-bib {
        flex: none;
        min-width: 34px;
        padding: 2px 5px;
        border-radius: 4px;
        background: #e2e8f0;
        color: #334155;
        font-size: 0.7rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        text-align: center;
    }

    .bracket-athlete-name {
        flex: 1 1 auto;
        min-width: 0;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .bracket-place {
        flex: none;
        color: #b45309;
        font-size: 0.7rem;
        font-weight: 700;
    }

    .bracket-name.is-empty {
        justify-content: center;
        border-style: dashed;
        border-color: #94a3b8;
        background: #f8fafc;
        color: #94a3b8;
        font-size: 0.75rem;
        text-align: center;
    }

    .bracket-connector {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 24px;
        padding-top: 40px;
    }

    .bracket-connector-line {
        position: relative;
        width: 2px;
        background: #1e293b;
        flex: 1;
    }

    .bracket-connector-line::before {
        content: '';
        position: absolute;
        top: -6px;
        left: -2px;
        width: 6px;
        height: 6px;
        border-top: 1.5px solid #1e293b;
        border-left: 1.5px solid #1e293b;
        border-right: 1.5px solid #1e293b;
    }

    .bracket-column.is-champion .bracket-column-header {
        border-color: #b45309;
        background: #fffbeb;
    }

    .bracket-column.is-champion .bracket-column-header .label {
        color: #92400e;
    }

    .bracket-column.is-champion .bracket-name {
        border-color: #b45309;
        background: #fffdf5;
    }

    .bracket-column.is-champion .bracket-bib {
        background: #fde68a;
        color: #92400e;
    }

    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #64748b;
    }

    .empty-state span {
        font-size: 3rem;
        display: block;
        margin-bottom: 1rem;
    }

    @media (max-width: 720px) {
        .bracket-header {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
@endpush

@section('content')
<main class="public-application-page event-race-page event-race-bracket-page tournament-bracket-page">
    {{-- Kepala bagan: KU + mata lomba aktif dan jalan kembali ke daftar peserta. --}}
    <div class="bracket-header">
        <div>
            <span class="account-eyebrow">BAGAN TURNAMEN</span>
            <h1>{{ $category }} · {{ $race }}</h1>
            <p class="bracket-subtitle">{{ $event->name }} · {{ $event->start_date->format('d/m/Y') }}–{{ $event->end_date->format('d/m/Y') }}</p>
        </div>
        <div>
            <a class="form-back-link" href="{{ route('events.registrations.index', $event) }}">← Kembali ke daftar peserta</a>
        </div>
    </div>

    {{-- Pemilih KU dan mata lomba: setiap tab memuat kolom bagan sendiri. --}}
    <nav class="bracket-tabs" aria-label="Pilih KU dan mata lomba">
        @foreach ($categories as $catName)
            <a class="bracket-tab {{ $catName === $category ? 'is-active' : '' }}"
               href="{{ route('owner.events.race.bracket', ['event' => $event, 'kategori' => $catName]) }}">{{ $catName }}</a>
        @endforeach
        @foreach ($races as $raceName)
            <a class="bracket-tab {{ $raceName === $race ? 'is-active' : '' }}"
               href="{{ route('owner.events.race.bracket', ['event' => $event, 'kategori' => $category, 'mata_lomba' => $raceName]) }}">{{ $raceName }}</a>
        @endforeach
    </nav>

    @if ($athletes->isEmpty() && collect($winners)->every(fn ($rows) => $rows->isEmpty()))
        {{-- Kartu kosong: belum ada atlet yang masuk KU + mata lomba ini. --}}
        <div class="empty-state">
            <span>🏆</span>
            <h3>Belum ada peserta</h3>
            <p>Belum ada atlet yang sudah dikategorikan untuk {{ $category }} · {{ $race }}.</p>
        </div>
    @else
        <p class="bracket-note">
            Kolom <strong>Penyisihan</strong> memuat seluruh atlet yang sudah masuk KU dan mata lomba ini.
            Kolom berikutnya tetap kosong sampai pemenang tiap babak ditetapkan.
        </p>

        {{-- Kartu bagan: penyisihan → perempat final → semifinal → final → juara. --}}
        <div class="tournament-bracket" aria-label="Bagan turnamen">
            @foreach ($stages as $stageIndex => $stage)
                @php
                    $isLast = $stageIndex === array_key_last($stages);
                    $isChampion = $stage['key'] === 'juara';
                    $rows = $stage['key'] === 'penyisihan'
                        ? $athletes
                        : ($winners[$stage['key']] ?? collect());
                    $emptyLabel = match ($stage['key']) {
                        'penyisihan' => 'Belum ada atlet',
                        'juara' => 'Juara belum ditentukan',
                        default => 'Menunggu pemenang',
                    };
                @endphp

                <section class="bracket-column {{ $isChampion ? 'is-champion' : '' }} {{ $stage['unused'] ? 'is-unused' : '' }}">
                    <header class="bracket-column-header {{ $stage['unused'] ? 'is-unused' : '' }}">
                        <span class="label">{{ $stage['label'] }}</span>
                        <span class="subtitle">{{ $stage['subtitle'] }}</span>
                    </header>

                    <div class="bracket-names">
                        @forelse ($rows as $row)
                            <div class="bracket-name">
                                <span class="bracket-bib">{{ $row['bib'] ?: '—' }}</span>
                                <span class="bracket-athlete-name">{{ $row['name'] }}</span>
                                @if ($isChampion)
                                    <span class="bracket-place">Juara {{ $loop->iteration }}</span>
                                @endif
                            </div>
                        @empty
                            <div class="bracket-name is-empty">{{ $emptyLabel }}</div>
                        @endforelse
                    </div>
                </section>

                @if (! $isLast)
                    <div class="bracket-connector" aria-hidden="true">
                        <div class="bracket-connector-line"></div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</main>
@endsection
