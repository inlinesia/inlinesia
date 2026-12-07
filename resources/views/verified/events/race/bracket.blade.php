@extends('layouts.public')

@section('title', 'Bagan Turnamen — '.$event->name)
@section('section', 'Kelola event')
@section('description', 'Bagan turnamen '.$category.' · '.$race.' · '.$event->name.'.')
@section('body-class', 'auth-page')

@push('styles')
<style>
    .tournament-bracket-page {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 1rem;
    }

    .bracket-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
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
        margin-bottom: 1.5rem;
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

    .tournament-bracket {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        align-items: flex-start;
        gap: 24px;
        min-width: max-content;
        overflow-x: auto;
        padding: 1rem 0;
    }

    .bracket-column {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 190px;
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
        color: #94a3b8;
    }

    .bracket-column-header.is-unused .label {
        color: #94a3b8;
    }

    .bracket-names {
        display: flex;
        flex-direction: column;
        gap: 6px;
        width: 100%;
        padding: 0 4px;
    }

    .bracket-name {
        display: block;
        border: 1.5px solid #1e293b;
        border-radius: 6px;
        background: #ffffff;
        padding: 6px 10px;
        font-size: 0.85rem;
        font-weight: 500;
        color: #0f172a;
        text-align: center;
        width: 100%;
        box-sizing: border-box;
    }

    .bracket-name.is-empty {
        border-style: dashed;
        border-color: #94a3b8;
        background: #f8fafc;
        color: #94a3b8;
    }

    .bracket-connector {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 24px;
        height: 100%;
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
</style>
@endpush

@section('content')
<main class="public-application-page event-race-page event-race-bracket-page tournament-bracket-page">
    <div class="bracket-header">
        <div>
            <span class="account-eyebrow">BAGAN TURNAMEN</span>
            <h1>{{ $category }} · {{ $race }}</h1>
            <p class="bracket-subtitle">{{ $event->name }} · {{ $event->start_date->format('d/m/Y') }}–{{ $event->end_date->format('d/m/Y') }}</p>
        </div>
        <div>
            <a class="form-back-link" href="{{ route('owner.events.race.day', ['event' => $event, 'kategori' => $category, 'mata_lomba' => $race]) }}">← Kembali ke hari lomba</a>
        </div>
    </div>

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

    @if ($groups->isEmpty())
        <div class="empty-state">
            <span>🏆</span>
            <h3>Belum ada data penyisihan</h3>
            <p>Data peserta dan babak untuk {{ $category }} · {{ $race }} belum tersusun.</p>
        </div>
    @else
        <div class="tournament-bracket" aria-label="Bagan turnamen">
            @foreach ($stages as $stageIndex => $stage)
                @php
                    $isLast = $stageIndex === array_key_last($stages);
                    $isChampion = $stage['key'] === 'juara';
                    $isUnused = str_contains($stage['subtitle'], 'Tidak dipakai');
                    $names = match ($stage['key']) {
                        'penyisihan' => $groups->flatMap(fn ($g) => $g->heats->flatMap(fn ($h) => $h->entries->where('status', 'finished')->sortBy('place')->values()->map(fn ($e) => $e->registration?->participant_name ?? 'Peserta')))->take(8),
                        'perempat-final' => collect([]),
                        'semifinal' => collect([]),
                        'final' => collect([]),
                        'juara' => collect([]),
                        default => collect([]),
                    };
                @endphp

                <div class="bracket-column {{ $isChampion ? 'is-champion' : '' }} {{ $isUnused ? 'is-unused' : '' }}">
                    <div class="bracket-column-header {{ $isUnused ? 'is-unused' : '' }}">
                        <span class="label">{{ $stage['label'] }}</span>
                        <span class="subtitle">{{ $stage['subtitle'] }}</span>
                    </div>

                    <div class="bracket-names">
                        @if ($names->isNotEmpty())
                            @foreach ($names as $name)
                                <span class="bracket-name">{{ $name }}</span>
                            @endforeach
                        @else
                            <span class="bracket-name is-empty">—</span>
                        @endif
                    </div>
                </div>

                @if (!$isLast)
                    <div class="bracket-connector">
                        <div class="bracket-connector-line"></div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</main>
@endsection
