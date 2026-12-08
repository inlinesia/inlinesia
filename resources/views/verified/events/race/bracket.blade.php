@extends('layouts.public')

@section('title', 'Bagan Turnamen — '.$event->name)
@section('section', 'Kelola event')
@section('description', 'Bagan turnamen '.$category.' · '.$race.' · '.$event->name.'.')
@section('body-class', 'auth-page event-bracket-page')

@section('content')
<style>
    /* =========================================================
       KARTU BAGAN TURNAMEN
       Gaya putih-hitam tegas mengikuti contoh Bagan.html milik
       pemilik. Semua aturan dibatasi ke .tournament-bracket-page
       supaya tidak menimpa halaman lain.
       ========================================================= */
    .tournament-bracket-page {
        width: 100%;
        max-width: none;
        margin: 0 auto;
        padding: 34px 16px 48px;
        color: #000000;
    }

    /* Halaman bagan selebar daftar peserta: navbar dan isi menempel penuh
       ke pinggir layar, bukan dibatasi kolom 1600px dengan padding 7.1%. */
    body.event-bracket-page .public-site {
        max-width: none;
        padding-right: 0;
        padding-left: 0;
    }

    body.event-bracket-page .public-header {
        margin: 0;
        border-radius: 0;
        border-right: 0;
        border-left: 0;
    }

    .tournament-bracket-page,
    .tournament-bracket-page *,
    .tournament-bracket-page *::before,
    .tournament-bracket-page *::after {
        box-sizing: border-box;
    }

    .tournament-bracket-page .bracket-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 2.5px solid #000000;
    }

    .tournament-bracket-page .bracket-header h1 {
        margin: 6px 0 4px;
        font-size: 1.45rem;
        font-weight: 800;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }

    .tournament-bracket-page .bracket-subtitle {
        margin: 0;
        color: #222222;
        font-size: 0.86rem;
        line-height: 1.45;
    }

    .tournament-bracket-page .bracket-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .tournament-bracket-page .bracket-header-actions a {
        display: inline-flex;
        align-items: center;
        min-height: 34px;
        padding: 0 12px;
        border: 2px solid #000000;
        border-radius: 6px;
        background: #ffffff;
        color: #000000;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
    }

    .tournament-bracket-page .bracket-header-actions a:hover {
        background: #000000;
        color: #ffffff;
    }

    .tournament-bracket-page .bracket-toolbar {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        align-items: center;
        gap: 10px;
        margin-bottom: 14px;
    }

    .tournament-bracket-page .bracket-global-control {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 2px solid #000000;
        padding: 6px 12px;
        border-radius: 6px;
        background-color: #ffffff;
        font-size: 0.82rem;
        font-weight: 700;
    }

    .tournament-bracket-page .bracket-btn {
        background-color: #ffffff;
        color: #000000;
        border: 2px solid #000000;
        padding: 7px 14px;
        font-size: 0.83rem;
        font-weight: 700;
        border-radius: 6px;
        cursor: pointer;
    }

    .tournament-bracket-page .bracket-btn:hover {
        background-color: #000000;
        color: #ffffff;
    }

    .tournament-bracket-page .bracket-btn-primary {
        background-color: #000000;
        color: #ffffff;
    }

    .tournament-bracket-page .bracket-btn-primary:hover {
        background-color: #333333;
    }

    /* Kartu simpan/rilis bagan di atas bagan. */
    .tournament-bracket-page .bracket-release-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
        padding: 10px 14px;
        border: 2px solid #000000;
        border-radius: 6px;
        background: #ffffff;
        box-shadow: 3px 3px 0 #000000;
    }

    .tournament-bracket-page .bracket-release-copy {
        display: grid;
        gap: 2px;
        font-size: 0.8rem;
    }

    .tournament-bracket-page .bracket-release-copy strong {
        font-weight: 800;
    }

    .tournament-bracket-page .bracket-release-copy span {
        color: #444444;
        font-size: 0.72rem;
    }

    /* Kartu pengaturan babak: mode, orang per heat, dan kuota lolos. */
    .tournament-bracket-page .bracket-settings-card {
        margin-bottom: 14px;
        padding: 14px;
        border: 2px solid #000000;
        border-radius: 6px;
        background: #ffffff;
    }

    .tournament-bracket-page .bracket-settings-heading h2 {
        margin: 5px 0 4px;
        font-size: 0.95rem;
        font-weight: 800;
    }

    .tournament-bracket-page .bracket-settings-heading p {
        margin: 0 0 10px;
        color: #444444;
        font-size: 0.73rem;
        line-height: 1.5;
    }

    .tournament-bracket-page .bracket-settings-errors {
        margin-bottom: 10px;
        padding: 8px 10px;
        border: 1.5px solid #b91c1c;
        border-radius: 4px;
        color: #7f1d1d;
        background: #fef2f2;
        font-size: 0.72rem;
        line-height: 1.5;
    }

    .tournament-bracket-page .bracket-settings-errors ul {
        margin: 4px 0 0;
        padding-left: 16px;
    }

    .tournament-bracket-page .bracket-settings-table-wrap {
        overflow-x: auto;
    }

    .tournament-bracket-page .bracket-settings-table {
        width: 100%;
        border-collapse: collapse;
    }

    .tournament-bracket-page .bracket-settings-table th,
    .tournament-bracket-page .bracket-settings-table td {
        padding: 6px 8px;
        border-bottom: 1px solid #000000;
        font-size: 0.74rem;
        text-align: left;
        vertical-align: middle;
    }

    .tournament-bracket-page .bracket-settings-table thead th {
        background: #000000;
        color: #ffffff;
        font-size: 0.66rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .tournament-bracket-page .bracket-settings-table tbody th {
        font-weight: 800;
        white-space: nowrap;
    }

    .tournament-bracket-page .bracket-settings-table tr.is-podium {
        background: #fafafa;
    }

    .tournament-bracket-page .bracket-settings-table select,
    .tournament-bracket-page .bracket-settings-table input[type="number"] {
        width: 100%;
        min-width: 64px;
        padding: 4px 6px;
        border: 1.5px solid #000000;
        border-radius: 4px;
        background: #ffffff;
        color: #000000;
        font: inherit;
        font-size: 0.74rem;
        font-weight: 700;
    }

    .tournament-bracket-page .bracket-settings-na {
        color: #888888;
        font-weight: 700;
    }

    .tournament-bracket-page .bracket-settings-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-top: 10px;
    }

    .tournament-bracket-page .bracket-settings-actions small {
        color: #555555;
        font-size: 0.7rem;
        line-height: 1.4;
    }

    .tournament-bracket-page .bracket-mobile-hint {
        text-align: center;
        margin-bottom: 14px;
    }

    .tournament-bracket-page .bracket-mobile-hint span {
        display: inline-block;
        font-size: 0.78rem;
        font-weight: 600;
        color: #111111;
        background-color: #f4f4f5;
        border: 1.5px solid #000000;
        padding: 4px 12px;
        border-radius: 999px;
    }

    /* Area geser horizontal untuk layar kecil. */
    .tournament-bracket-page .bracket-scroll-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 2px solid #000000;
        border-radius: 8px;
        background-color: #ffffff;
        padding: clamp(8px, 1.4vw, 20px);
    }

    .tournament-bracket-page .bracket-scroll-wrapper::-webkit-scrollbar {
        height: 10px;
    }

    .tournament-bracket-page .bracket-scroll-wrapper::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 4px;
    }

    .tournament-bracket-page .bracket-scroll-wrapper::-webkit-scrollbar-thumb {
        background: #666666;
        border-radius: 4px;
    }

    /* Lebar kolom mengikuti layar: semua tahap berbagi ruang yang
       tersedia dari kiri ke kanan, termasuk saat layar di-zoom. */
    .tournament-bracket-page .bracket-board {
        position: relative;
        display: flex;
        align-items: stretch;
        width: 100%;
        min-width: 0;
        gap: clamp(8px, 1.6vw, 68px);
        padding-bottom: 10px;
    }

    .tournament-bracket-page .connector-svg {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 1;
    }

    .tournament-bracket-page .stage-column {
        display: flex;
        flex: 1 1 0;
        flex-direction: column;
        width: auto;
        min-width: 0;
        position: relative;
        z-index: 2;
    }

    /* Kartu pengaturan ringkas di atas tiap babak. */
    .tournament-bracket-page .stage-settings {
        border: 2px solid #000000;
        border-radius: 6px;
        background-color: #ffffff;
        padding: 10px 12px;
        margin-bottom: 24px;
        box-shadow: 3px 3px 0 #000000;
    }

    .tournament-bracket-page .stage-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        border-bottom: 1.5px solid #000000;
        padding-bottom: 6px;
        margin-bottom: 8px;
    }

    .tournament-bracket-page .stage-title {
        font-size: 0.92rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .tournament-bracket-page .stage-badge {
        font-size: 0.66rem;
        font-weight: 800;
        padding: 2px 6px;
        border: 1.5px solid #000000;
        border-radius: 4px;
        text-transform: uppercase;
        background-color: #000000;
        color: #ffffff;
    }

    .tournament-bracket-page .stage-badge.skipped {
        background-color: #ffffff;
        color: #444444;
        border-style: dashed;
    }

    .tournament-bracket-page .setting-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 8px;
    }

    .tournament-bracket-page .setting-field {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }

    .tournament-bracket-page .setting-field.full-width {
        grid-column: span 2;
    }

    .tournament-bracket-page .setting-field label {
        font-size: 0.72rem;
        font-weight: 700;
        color: #000000;
    }

    .tournament-bracket-page .setting-field input {
        width: 100%;
        min-width: 0;
        padding: 5px 6px;
        border: 1.5px solid #000000;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: 700;
        background-color: #f3f4f6;
        color: #333333;
    }

    .tournament-bracket-page .stage-summary {
        font-size: 0.72rem;
        color: #111111;
        font-weight: 600;
        border-top: 1px dashed #666666;
        padding-top: 6px;
        line-height: 1.35;
    }

    .tournament-bracket-page .stage-column.is-skipped .stage-settings {
        border-style: dashed;
        box-shadow: none;
        background-color: #fafafa;
    }

    .tournament-bracket-page .stage-column.is-skipped .heats-list {
        opacity: 0.45;
    }

    .tournament-bracket-page .stage-column.is-skipped .heat-box {
        border-style: dashed;
    }

    /* Daftar kotak heat dan baris peserta. */
    .tournament-bracket-page .heats-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
        justify-content: space-around;
        flex-grow: 1;
    }

    .tournament-bracket-page .heat-box {
        border: 2px solid #000000;
        border-radius: 6px;
        background-color: #ffffff;
        overflow: hidden;
        position: relative;
    }

    .tournament-bracket-page .heat-header {
        background-color: #000000;
        color: #ffffff;
        padding: 5px 10px;
        font-size: 0.75rem;
        font-weight: 800;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        letter-spacing: 0.3px;
    }

    .tournament-bracket-page .stage-column.is-skipped .heat-header {
        background-color: #666666;
    }

    .tournament-bracket-page .heat-header span.quota {
        font-size: 0.7rem;
        font-weight: 600;
    }

    .tournament-bracket-page .heat-slots {
        display: flex;
        flex-direction: column;
    }

    .tournament-bracket-page .slot-row {
        display: flex;
        align-items: center;
        min-height: 38px;
        padding: 3px 8px;
        border-bottom: 1px solid #000000;
        background-color: #ffffff;
        gap: 6px;
    }

    .tournament-bracket-page .slot-row:last-child {
        border-bottom: none;
    }

    .tournament-bracket-page .slot-row.is-qualified {
        background-color: #f4f4f5;
    }

    .tournament-bracket-page .slot-row.is-empty {
        background-color: #fafafa;
        color: #777777;
    }

    .tournament-bracket-page .slot-num {
        font-size: 0.74rem;
        font-weight: 800;
        width: 18px;
        flex-shrink: 0;
        color: #000000;
    }

    .tournament-bracket-page .slot-bib {
        flex-shrink: 0;
        min-width: 30px;
        padding: 2px 4px;
        border: 1px solid #000000;
        border-radius: 3px;
        background: #e4e4e7;
        color: #000000;
        font-size: 0.66rem;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
        text-align: center;
    }

    .tournament-bracket-page .slot-name {
        flex: 1;
        min-width: 0;
        font-size: 0.82rem;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .tournament-bracket-page .slot-name.is-empty {
        color: #888888;
        font-weight: 400;
    }

    .tournament-bracket-page .slot-place {
        flex-shrink: 0;
        font-size: 0.68rem;
        font-weight: 800;
    }

    .tournament-bracket-page .qualify-mark {
        flex-shrink: 0;
        padding: 3px 7px;
        border: 1.5px solid #000000;
        border-radius: 4px;
        background-color: #000000;
        color: #ffffff;
        font-size: 0.68rem;
        font-weight: 800;
        white-space: nowrap;
    }

    /* Kolom podium juara. */
    .tournament-bracket-page .podium-column {
        flex: 1.2 1 0;
        min-width: 0;
    }

    .tournament-bracket-page .podium-header-card {
        border: 2px solid #000000;
        border-radius: 6px;
        background-color: #000000;
        color: #ffffff;
        padding: 12px;
        margin-bottom: 24px;
        text-align: center;
    }

    .tournament-bracket-page .podium-header-card h2 {
        margin: 0;
        font-size: 0.95rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .tournament-bracket-page .podium-header-card p {
        margin: 3px 0 0;
        font-size: 0.72rem;
        color: #e4e4e7;
    }

    .tournament-bracket-page .podium-stage-area {
        display: flex;
        flex-direction: column;
        justify-content: center;
        flex-grow: 1;
    }

    .tournament-bracket-page .podium-wrapper-box {
        border: 2px solid #000000;
        border-radius: 8px;
        padding: 18px 12px 14px;
        background-color: #ffffff;
        box-shadow: 4px 4px 0 #000000;
    }

    .tournament-bracket-page .podium-pyramid {
        display: grid;
        grid-template-columns: 1fr 1.12fr 1fr;
        align-items: end;
        gap: 8px;
        margin-top: 6px;
    }

    .tournament-bracket-page .podium-pedestal {
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .tournament-bracket-page .podium-name-card {
        width: 100%;
        border: 2px solid #000000;
        border-radius: 5px;
        padding: 6px 5px;
        margin-bottom: 6px;
        background-color: #ffffff;
        text-align: center;
    }

    .tournament-bracket-page .podium-pedestal.rank-1 .podium-name-card {
        background-color: #fef9c3;
    }

    .tournament-bracket-page .podium-pedestal.rank-2 .podium-name-card {
        background-color: #f4f4f5;
    }

    .tournament-bracket-page .podium-pedestal.rank-3 .podium-name-card {
        background-color: #ffedd5;
    }

    .tournament-bracket-page .podium-medal {
        display: block;
        font-size: 0.68rem;
        font-weight: 800;
        text-transform: uppercase;
        margin-bottom: 3px;
    }

    .tournament-bracket-page .podium-name {
        display: block;
        min-height: 18px;
        border-bottom: 1px dashed #000000;
        font-size: 0.78rem;
        font-weight: 800;
        overflow-wrap: anywhere;
    }

    .tournament-bracket-page .podium-name.is-empty {
        color: #666666;
        font-weight: 500;
    }

    .tournament-bracket-page .podium-bib {
        display: inline-block;
        margin-top: 3px;
        font-size: 0.62rem;
        font-weight: 700;
        color: #444444;
    }

    .tournament-bracket-page .podium-block {
        width: 100%;
        border: 2px solid #000000;
        border-bottom-width: 3px;
        border-radius: 5px 5px 0 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-weight: 900;
        color: #000000;
    }

    .tournament-bracket-page .podium-pedestal.rank-1 .podium-block {
        height: 112px;
        background-color: #facc15;
    }

    .tournament-bracket-page .podium-pedestal.rank-2 .podium-block {
        height: 82px;
        background-color: #e4e4e7;
    }

    .tournament-bracket-page .podium-pedestal.rank-3 .podium-block {
        height: 62px;
        background-color: #fdba74;
    }

    .tournament-bracket-page .podium-block .rank-num {
        font-size: 1.35rem;
        line-height: 1;
    }

    .tournament-bracket-page .podium-block .rank-label {
        font-size: 0.65rem;
        text-transform: uppercase;
        margin-top: 3px;
        letter-spacing: 0.4px;
    }

    .tournament-bracket-page .podium-extra {
        margin: 12px 0 0;
        padding: 0;
        list-style: none;
        display: grid;
        gap: 4px;
        font-size: 0.72rem;
    }

    .tournament-bracket-page .podium-extra li {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 6px;
        border: 1px solid #000000;
        border-radius: 4px;
    }

    .tournament-bracket-page .podium-footer-note {
        margin-top: 12px;
        padding-top: 8px;
        border-top: 1px dashed #000000;
        font-size: 0.71rem;
        color: #222222;
        text-align: center;
        line-height: 1.35;
    }

    .tournament-bracket-page .bracket-empty-state {
        padding: 48px 16px;
        border: 2px dashed #000000;
        border-radius: 8px;
        text-align: center;
    }

    .tournament-bracket-page .bracket-empty-state span {
        display: block;
        margin-bottom: 8px;
        font-size: 2.6rem;
    }

    .tournament-bracket-page .bracket-empty-state h3 {
        margin: 0 0 6px;
        font-size: 1rem;
        font-weight: 800;
    }

    .tournament-bracket-page .bracket-empty-state p {
        margin: 0;
        font-size: 0.82rem;
        color: #444444;
    }

    @media (max-width: 900px) {
        .tournament-bracket-page .bracket-header h1 {
            font-size: 1.15rem;
        }

        .tournament-bracket-page .setting-grid {
            grid-template-columns: 1fr;
        }

        .tournament-bracket-page .setting-field.full-width {
            grid-column: auto;
        }

        .tournament-bracket-page .stage-title {
            font-size: 0.8rem;
            overflow-wrap: anywhere;
        }

        .tournament-bracket-page .stage-badge {
            font-size: 0.56rem;
        }

        .tournament-bracket-page .stage-settings {
            padding: 7px 8px;
            margin-bottom: 14px;
            box-shadow: 2px 2px 0 #000000;
        }

        .tournament-bracket-page .heat-header {
            flex-wrap: wrap;
            gap: 2px 6px;
            padding: 4px 6px;
            font-size: 0.64rem;
        }

        .tournament-bracket-page .heat-header span.quota {
            font-size: 0.58rem;
        }

        .tournament-bracket-page .slot-row {
            gap: 4px;
            padding: 3px 5px;
        }

        .tournament-bracket-page .slot-num {
            width: 14px;
            font-size: 0.62rem;
        }

        .tournament-bracket-page .slot-bib {
            min-width: 22px;
            padding: 1px 3px;
            font-size: 0.58rem;
        }

        .tournament-bracket-page .slot-name {
            font-size: 0.72rem;
        }

        .tournament-bracket-page .podium-header-card {
            padding: 8px;
            margin-bottom: 14px;
        }

        .tournament-bracket-page .podium-header-card h2 {
            font-size: 0.76rem;
        }

        .tournament-bracket-page .podium-header-card p {
            font-size: 0.6rem;
        }

        .tournament-bracket-page .podium-medal {
            font-size: 0.56rem;
        }

        .tournament-bracket-page .podium-name {
            font-size: 0.66rem;
        }

        .tournament-bracket-page .podium-footer-note {
            font-size: 0.6rem;
        }

        .tournament-bracket-page .podium-pyramid {
            grid-template-columns: 1fr;
        }

        .tournament-bracket-page .podium-pedestal.rank-1 .podium-block {
            height: 84px;
        }

        .tournament-bracket-page .podium-pedestal.rank-2 .podium-block {
            height: 64px;
        }

        .tournament-bracket-page .podium-pedestal.rank-3 .podium-block {
            height: 52px;
        }
    }

    @media (max-width: 720px) {
        .tournament-bracket-page .bracket-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .tournament-bracket-page .bracket-scroll-wrapper {
            padding: 6px;
        }

        .tournament-bracket-page .bracket-board {
            gap: 5px;
        }

        .tournament-bracket-page .qualify-mark {
            display: none;
        }
    }

    @media print {
        .tournament-bracket-page .bracket-toolbar,
        .tournament-bracket-page .bracket-mobile-hint,
        .tournament-bracket-page .bracket-header-actions {
            display: none !important;
        }

        .tournament-bracket-page .bracket-scroll-wrapper {
            border: none;
            overflow: visible;
            padding: 0;
        }
    }
</style>

<main class="public-application-page event-race-page event-race-bracket-page tournament-bracket-page">
    {{-- Kartu kepala: KU + mata lomba aktif dan jalan kembali ke daftar peserta. --}}
    <header class="bracket-header">
        <div>
            <span class="account-eyebrow">BAGAN TURNAMEN</span>
            <h1>{{ $category }} · {{ $race }}{{ $genderLabel !== '' ? ' · '.$genderLabel : '' }}</h1>
            <p class="bracket-subtitle">{{ $event->name }} · {{ $event->start_date->format('d/m/Y') }}–{{ $event->end_date->format('d/m/Y') }} · {{ $event->venue }}</p>
        </div>
        <div class="bracket-header-actions">
            @if ($canManage)
                <a href="{{ route('events.registrations.index', $event) }}">← Kembali ke daftar peserta</a>
                <a href="{{ route('owner.events.race.day', ['event' => $event, 'kategori' => $category, 'mata_lomba' => $race]) }}">Kelola hasil →</a>
            @else
                <a href="{{ route('guest.dashboard') }}">← Kembali ke dasbor</a>
            @endif
        </div>
    </header>

    @if ($canManage)
        {{-- Tombol simpan: bagan baru bisa dibuka peserta setelah dirilis. --}}
        <div class="bracket-release-bar">
            <div class="bracket-release-copy">
                <strong>Bagikan bagan ke peserta</strong>
                <span>{{ $setting->isBracketReleased() ? 'Bagan sudah tampil di dasbor peserta.' : 'Bagan belum tampil untuk peserta.' }}</span>
            </div>
            <form method="POST" action="{{ route('owner.events.race.bracket.release', $event) }}">
                @csrf
                <input type="hidden" name="kategori" value="{{ $category }}">
                <input type="hidden" name="mata_lomba" value="{{ $race }}">
                <input type="hidden" name="gender" value="{{ $gender }}">
                <input type="hidden" name="release" value="{{ $setting->isBracketReleased() ? '0' : '1' }}">
                <button type="submit" class="bracket-btn bracket-btn-primary">
                    {{ $setting->isBracketReleased() ? 'Tarik bagan' : 'Simpan bagan' }}
                </button>
            </form>
        </div>
    @endif

    @if ($canManage)
        {{-- Kartu pengaturan babak: mode, orang per heat, dan kuota lolos. --}}
        <section class="bracket-settings-card" aria-label="Pengaturan babak bagan">
            <div class="bracket-settings-heading">
                <div>
                    <span class="account-eyebrow">PENGATURAN BAGAN</span>
                    <h2>Atur babak, orang per heat, dan yang lolos</h2>
                    <p>Jumlah kotak nama di babak berikutnya = jumlah heat × yang lolos. Contoh: 3 heat × 2 lolos = 6 kotak; 3 heat × 3 lolos = 9 kotak.</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="bracket-settings-errors" role="alert">
                    <strong>Pengaturan belum bisa disimpan.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('owner.events.race.bracket.settings', $event) }}" class="bracket-settings-form">
                @csrf
                <input type="hidden" name="kategori" value="{{ $category }}">
                <input type="hidden" name="mata_lomba" value="{{ $race }}">
                <input type="hidden" name="gender" value="{{ $gender }}">

                <div class="bracket-settings-table-wrap">
                    <table class="bracket-settings-table">
                        <thead>
                            <tr>
                                <th scope="col">Babak</th>
                                <th scope="col">Mode</th>
                                <th scope="col">Orang per heat</th>
                                <th scope="col">Lolos ke babak berikutnya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stageSettings as $stage)
                                <tr class="{{ $stage['is_podium'] ? 'is-podium' : '' }}">
                                    <th scope="row">{{ $stage['label'] }}</th>
                                    <td>
                                        <select name="stages[{{ $stage['key'] }}][mode]" aria-label="Mode {{ $stage['label'] }}">
                                            @foreach ($modes as $value => $label)
                                                <option value="{{ $value }}" @selected($stage['mode'] === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        @if ($stage['is_podium'])
                                            <input type="hidden" name="stages[{{ $stage['key'] }}][per_heat]" value="1">
                                            <span class="bracket-settings-na">—</span>
                                        @else
                                            <input type="number" name="stages[{{ $stage['key'] }}][per_heat]" value="{{ $stage['per_heat'] }}" min="1" max="50" aria-label="Orang per heat {{ $stage['label'] }}">
                                        @endif
                                    </td>
                                    <td>
                                        @if ($stage['is_podium'])
                                            <input type="hidden" name="stages[{{ $stage['key'] }}][advance]" value="1">
                                            <span class="bracket-settings-na">—</span>
                                        @else
                                            <input type="number" name="stages[{{ $stage['key'] }}][advance]" value="{{ $stage['advance'] }}" min="1" max="50" aria-label="Yang lolos {{ $stage['label'] }}">
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="bracket-settings-actions">
                    <button type="submit" class="bracket-btn bracket-btn-primary">Simpan pengaturan</button>
                    <small>Menyimpan pengaturan juga menyelaraskan angka babak awal yang dipakai di hari lomba.</small>
                </div>
            </form>
        </section>
    @endif

    @if (! $hasBracketData)
        {{-- Kartu kosong: belum ada atlet yang masuk KU + mata lomba ini. --}}
        <div class="bracket-empty-state">
            <span>🏆</span>
            <h3>Belum ada peserta</h3>
            <p>Belum ada atlet yang sudah dikategorikan untuk {{ $category }} · {{ $race }}.</p>
        </div>
    @else
        {{-- Toolbar ringan: cetak bagan. Tombol lain dari contoh HTML tidak
             dipakai karena data bagan berasal dari pendaftaran sungguhan. --}}
        <div class="bracket-toolbar">
            <div class="bracket-global-control">
                <span>{{ $setting->stageLabel() }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $setting->scoringLabel() }}</span>
            </div>
            <button type="button" class="bracket-btn" onclick="window.print()">Cetak / PDF</button>
        </div>

        <div class="bracket-mobile-hint">
            <span>⇄ Geser bagan ke kiri / kanan untuk melihat seluruh babak piramid di layar HP</span>
        </div>

        {{-- Kartu bagan: empat kolom babak + kolom podium juara. --}}
        <div class="bracket-scroll-wrapper">
            <div class="bracket-board" id="bracketBoard">
                <svg class="connector-svg" id="connectorSvg" aria-hidden="true"></svg>

                @foreach ($columns as $column)
                    <section class="stage-column {{ $column['is_used'] ? '' : 'is-skipped' }}" data-effective-mode="{{ ! $column['is_used'] ? 'skip' : ($column['is_podium_round'] ? 'podium' : 'normal') }}">
                        {{-- Pengaturan ringkas per babak; nilainya hanya baca. --}}
                        <div class="stage-settings">
                            <div class="stage-title-bar">
                                <span class="stage-title">{{ $column['label'] }}</span>
                                <span class="stage-badge {{ $column['is_used'] ? '' : 'skipped' }}">{{ $column['badge'] }}</span>
                            </div>
                            <div class="setting-grid">
                                @foreach ($column['settings'] as $field)
                                    <div class="setting-field {{ $loop->last && $loop->count === 3 ? 'full-width' : '' }}">
                                        <label>{{ $field['label'] }}</label>
                                        <input type="text" value="{{ $field['value'] }}" disabled>
                                    </div>
                                @endforeach
                            </div>
                            <div class="stage-summary">{{ $column['summary'] }}</div>
                        </div>

                        {{-- Kotak heat: baris peserta dan tanda lolos. --}}
                        <div class="heats-list">
                            @forelse ($column['heats'] as $heat)
                                <div class="heat-box">
                                    <div class="heat-header">
                                        <span>{{ $heat['label'] }}</span>
                                        <span class="quota">{{ $heat['quota'] }}</span>
                                    </div>
                                    <div class="heat-slots">
                                        @foreach ($heat['slots'] as $slot)
                                            <div @class(['slot-row', 'is-qualified' => $slot['qualified'], 'is-empty' => $slot['empty']])>
                                                <span class="slot-num">{{ $slot['number'] }}.</span>
                                                @if ($slot['empty'])
                                                    <span class="slot-name is-empty">Menunggu peserta</span>
                                                @else
                                                    <span class="slot-bib">{{ $slot['bib'] ?: '—' }}</span>
                                                    <span class="slot-name">{{ $slot['name'] }}</span>
                                                    @if ($slot['place'])
                                                        <span class="slot-place">#{{ $slot['place'] }}</span>
                                                    @elseif ($slot['qualified'])
                                                        <span class="qualify-mark">✓ Lolos</span>
                                                    @endif
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <div class="heat-box">
                                    <div class="heat-header">
                                        <span>KOSONG</span>
                                        <span class="quota">Tidak dipakai</span>
                                    </div>
                                    <div class="heat-slots">
                                        <div class="slot-row is-empty">
                                            <span class="slot-name is-empty">Babak ini tidak dipakai format.</span>
                                        </div>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </section>
                @endforeach

                {{-- Kolom podium: Juara 2 kiri, Juara 1 tengah, Juara 3 kanan. --}}
                @if ($showsPodium)
                    <section class="stage-column podium-column" data-effective-mode="podium_target">
                    <div class="podium-header-card">
                        <h2>🏆 Podium Juara</h2>
                        <p>Klasemen akhir {{ $setting->champion_count }} juara</p>
                    </div>
                    <div class="podium-stage-area">
                        <div class="podium-wrapper-box" id="podiumTargetBox">
                            <div class="podium-pyramid">
                                @foreach ([2, 1, 3] as $rank)
                                    @php
                                        $winner = collect($podium)->firstWhere('rank', $rank) ?? ['rank' => $rank, 'bib' => null, 'name' => '', 'empty' => true];
                                        $medal = match ($rank) {
                                            1 => '🥇',
                                            2 => '🥈',
                                            default => '🥉',
                                        };
                                        $blockLabel = match ($rank) {
                                            1 => 'Emas',
                                            2 => 'Perak',
                                            default => 'Perunggu',
                                        };
                                    @endphp
                                    <div class="podium-pedestal rank-{{ $rank }}">
                                        <div class="podium-name-card">
                                            <span class="podium-medal">{{ $medal }} Juara {{ $rank }}</span>
                                            <span class="podium-name {{ $winner['empty'] ? 'is-empty' : '' }}">{{ $winner['name'] ?: 'Belum ditentukan' }}</span>
                                            @if ($winner['bib'])
                                                <span class="podium-bib">BIB {{ $winner['bib'] }}</span>
                                            @endif
                                        </div>
                                        <div class="podium-block">
                                            <span class="rank-num">{{ $rank }}</span>
                                            <span class="rank-label">{{ $blockLabel }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if (count($podium) > 3)
                                <ul class="podium-extra">
                                    @foreach (array_slice($podium, 3) as $winner)
                                        <li>
                                            <strong>Juara {{ $winner['rank'] }}</strong>
                                            <span>{{ $winner['name'] ?: 'Belum ditentukan' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="podium-footer-note">
                                Terisi otomatis dari hasil final, atau kosong sampai pemenang ditetapkan.
                            </div>
                        </div>
                    </div>
                </section>
                @endif
            </div>
        </div>
    @endif
</main>

<script>
    // Menggambar garis penghubung hitam antar kotak heat, mengikuti
    // logika contoh Bagan.html: beberapa kotak sumber menyatu ke satu
    // kotak tujuan, atau satu sumber bercabang ke beberapa tujuan.
    (function () {
        const board = document.getElementById('bracketBoard');
        const svg = document.getElementById('connectorSvg');

        if (!board || !svg) {
            return;
        }

        function createSvgLine(x1, y1, x2, y2) {
            const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
            line.setAttribute('x1', x1);
            line.setAttribute('y1', y1);
            line.setAttribute('x2', x2);
            line.setAttribute('y2', y2);
            line.setAttribute('stroke', '#000000');
            line.setAttribute('stroke-width', '2');
            line.setAttribute('stroke-linecap', 'square');
            svg.appendChild(line);
        }

        function connectGroupToSingleTarget(boardRect, sourceBoxes, targetBox) {
            const targetRect = targetBox.getBoundingClientRect();
            const endX = targetRect.left - boardRect.left;
            const endY = (targetRect.top - boardRect.top) + (targetRect.height / 2);

            const sourcePoints = sourceBoxes.map(box => {
                const rect = box.getBoundingClientRect();
                return {
                    x: rect.right - boardRect.left,
                    y: (rect.top - boardRect.top) + (rect.height / 2)
                };
            });

            if (sourcePoints.length === 0) {
                return;
            }

            const startX = sourcePoints[0].x;
            const midX = startX + (endX - startX) / 2;

            sourcePoints.forEach(point => createSvgLine(point.x, point.y, midX, point.y));

            const allYs = sourcePoints.map(point => point.y).concat([endY]);
            const minY = Math.min.apply(null, allYs);
            const maxY = Math.max.apply(null, allYs);
            if (maxY - minY > 0.5) {
                createSvgLine(midX, minY, midX, maxY);
            }

            createSvgLine(midX, endY, endX, endY);
        }

        function connectSingleSourceToGroup(boardRect, sourceBox, targetBoxes) {
            const sourceRect = sourceBox.getBoundingClientRect();
            const startX = sourceRect.right - boardRect.left;
            const startY = (sourceRect.top - boardRect.top) + (sourceRect.height / 2);

            const targetPoints = targetBoxes.map(box => {
                const rect = box.getBoundingClientRect();
                return {
                    x: rect.left - boardRect.left,
                    y: (rect.top - boardRect.top) + (rect.height / 2)
                };
            });

            if (targetPoints.length === 0) {
                return;
            }

            const endX = targetPoints[0].x;
            const midX = startX + (endX - startX) / 2;

            createSvgLine(startX, startY, midX, startY);

            const allYs = targetPoints.map(point => point.y).concat([startY]);
            const minY = Math.min.apply(null, allYs);
            const maxY = Math.max.apply(null, allYs);
            if (maxY - minY > 0.5) {
                createSvgLine(midX, minY, midX, maxY);
            }

            targetPoints.forEach(point => createSvgLine(midX, point.y, point.x, point.y));
        }

        function drawConnectorLines() {
            const boardRect = board.getBoundingClientRect();
            svg.setAttribute('width', board.scrollWidth);
            svg.setAttribute('height', board.scrollHeight);
            svg.innerHTML = '';

            const columns = Array.from(board.querySelectorAll('.stage-column'))
                .filter(column => column.dataset.effectiveMode !== 'skip');
            const podiumBox = document.getElementById('podiumTargetBox');

            for (let index = 0; index < columns.length - 1; index++) {
                const sourceColumn = columns[index];
                const targetColumn = columns[index + 1];
                const sourceBoxes = Array.from(sourceColumn.querySelectorAll('.heat-box'));
                const targetBoxes = targetColumn.classList.contains('podium-column')
                    ? [podiumBox].filter(Boolean)
                    : Array.from(targetColumn.querySelectorAll('.heat-box'));

                if (sourceBoxes.length === 0 || targetBoxes.length === 0) {
                    continue;
                }

                const ratio = sourceBoxes.length / targetBoxes.length;

                if (ratio >= 1) {
                    for (let target = 0; target < targetBoxes.length; target++) {
                        const start = Math.floor(target * ratio);
                        const end = Math.floor((target + 1) * ratio);
                        const group = sourceBoxes.slice(start, Math.max(start + 1, end));
                        connectGroupToSingleTarget(boardRect, group, targetBoxes[target]);
                    }
                } else {
                    const reverseRatio = targetBoxes.length / sourceBoxes.length;
                    for (let source = 0; source < sourceBoxes.length; source++) {
                        const start = Math.floor(source * reverseRatio);
                        const end = Math.floor((source + 1) * reverseRatio);
                        const group = targetBoxes.slice(start, Math.max(start + 1, end));
                        connectSingleSourceToGroup(boardRect, sourceBoxes[source], group);
                    }
                }
            }
        }

        window.addEventListener('load', drawConnectorLines);
        window.addEventListener('resize', () => window.requestAnimationFrame(drawConnectorLines));

        if (document.readyState !== 'loading') {
            window.requestAnimationFrame(drawConnectorLines);
        } else {
            document.addEventListener('DOMContentLoaded', drawConnectorLines);
        }
    })();
</script>
@endsection
