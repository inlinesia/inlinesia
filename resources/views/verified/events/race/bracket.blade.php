@extends('layouts.public')

@section('title', 'Bagan Turnamen — '.$event->name)
@section('section', 'Kelola event')
@section('description', 'Bagan turnamen '.$category.' · '.$race.' · '.$event->name.'.')
@section('body-class', 'auth-page event-bracket-page')

@section('content')
<style>
    /* =========================================================
       KARTU BAGAN TURNAMEN · TEMA CERIA
       Warna, sudut, bayangan, dan tipografi memakai token Ceria
       (resources/css/ceria-theme.css) supaya menyatu dengan
       halaman lain. Semua aturan dibatasi ke .tournament-bracket-page.
       ========================================================= */
    .tournament-bracket-page {
        width: 100%;
        max-width: none;
        margin: 0 auto;
        padding: 34px 16px 48px;
        color: var(--text-primary, #1e293b);
        font-family: var(--font-body, 'Nunito', ui-rounded, system-ui, sans-serif);
    }

    .tournament-bracket-page,
    .tournament-bracket-page *,
    .tournament-bracket-page *::before,
    .tournament-bracket-page *::after {
        box-sizing: border-box;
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

    .tournament-bracket-page .bracket-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 2.5px dashed var(--border-soft, #dce7f2);
    }

    .tournament-bracket-page .bracket-header h1 {
        margin: 6px 0 4px;
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: var(--text-xl, 1.5rem);
        font-weight: 800;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }

    .tournament-bracket-page .bracket-subtitle {
        margin: 0;
        color: var(--text-secondary, #475569);
        font-size: var(--text-xs, 0.85rem);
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
        padding: 0 14px;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--bg-surface, #ffffff);
        box-shadow: var(--shadow-sticker-sm, 0 3px 0 #2b2d42);
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: var(--text-xs, 0.8rem);
        font-weight: 700;
        text-decoration: none;
        transition: transform 0.16s var(--ease-bounce, ease), box-shadow 0.16s var(--ease-bounce, ease);
    }

    .tournament-bracket-page .bracket-header-actions a:hover {
        background: var(--grad-sky-roll, linear-gradient(135deg, #38bdf8, #3bceac));
        box-shadow: var(--shadow-sticker, 0 5px 0 #2b2d42);
        transform: translateY(-2px);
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
        padding: 6px 14px;
        border: 2px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--bg-soft-lemon, #fff8dc);
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: var(--text-xs, 0.8rem);
        font-weight: 700;
    }

    .tournament-bracket-page .bracket-btn {
        padding: 7px 16px;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--bg-surface, #ffffff);
        box-shadow: var(--shadow-sticker-sm, 0 3px 0 #2b2d42);
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: var(--text-xs, 0.8rem);
        font-weight: 700;
        cursor: pointer;
        transition: transform 0.16s var(--ease-bounce, ease), box-shadow 0.16s var(--ease-bounce, ease);
    }

    .tournament-bracket-page .bracket-btn:hover {
        box-shadow: var(--shadow-sticker, 0 5px 0 #2b2d42);
        transform: translateY(-2px);
    }

    .tournament-bracket-page .bracket-btn-primary {
        background: var(--grad-sunny, linear-gradient(135deg, #ffd23f, #ff6b35));
        color: var(--text-primary, #1e293b);
    }

    .tournament-bracket-page .bracket-btn-primary:hover {
        background: var(--grad-sunny, linear-gradient(135deg, #ffd23f, #ff6b35));
        color: var(--text-primary, #1e293b);
    }

    /* Kartu simpan/rilis bagan di atas bagan. */
    .tournament-bracket-page .bracket-release-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
        padding: 12px 16px;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-md, 18px);
        background: var(--bg-soft-lemon, #fff8dc);
        box-shadow: var(--shadow-sticker-sm, 0 3px 0 #2b2d42);
    }

    .tournament-bracket-page .bracket-release-copy {
        display: grid;
        gap: 2px;
        font-size: var(--text-xs, 0.8rem);
    }

    .tournament-bracket-page .bracket-release-copy strong {
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-weight: 800;
    }

    .tournament-bracket-page .bracket-release-copy span {
        color: var(--text-secondary, #475569);
        font-size: var(--text-xs, 0.72rem);
    }

    .tournament-bracket-page .bracket-settings-errors {
        margin-bottom: 12px;
        padding: 10px 14px;
        border: 2px solid var(--status-error, #ef4444);
        border-radius: var(--radius-md, 18px);
        background: var(--status-error-bg, #fee2e2);
        color: var(--status-error, #ef4444);
        font-size: var(--text-xs, 0.75rem);
        font-weight: 700;
        line-height: 1.5;
    }

    .tournament-bracket-page .bracket-settings-errors ul {
        margin: 4px 0 0;
        padding-left: 18px;
    }

    .tournament-bracket-page .bracket-empty-note {
        margin: 0 0 12px;
        padding: 10px 14px;
        border: 2px dashed var(--border-ink, #2b2d42);
        border-radius: var(--radius-md, 18px);
        background: var(--bg-soft-sky, #eef9ff);
        color: var(--text-secondary, #475569);
        font-size: var(--text-xs, 0.78rem);
        font-weight: 600;
        line-height: 1.5;
    }

    .tournament-bracket-page .bracket-mobile-hint {
        margin-bottom: 14px;
        text-align: center;
    }

    .tournament-bracket-page .bracket-system-field {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: var(--text-xs, 0.8rem);
        font-weight: 700;
    }

    .tournament-bracket-page .bracket-system-field select {
        padding: 6px 10px;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--bg-surface, #ffffff);
        box-shadow: var(--shadow-sticker-sm, 0 3px 0 #2b2d42);
        color: var(--text-primary, #1e293b);
        font-family: var(--font-body, 'Nunito', ui-rounded, sans-serif);
        font-size: var(--text-xs, 0.8rem);
        font-weight: 700;
    }

    .tournament-bracket-page .bracket-execute-form {
        display: contents;
    }

    .tournament-bracket-page .execute-heat-form {
        display: block;
    }

    .tournament-bracket-page .execute-heat-form.is-done .heat-slots {
        background: var(--bg-soft-lemon, #fff8dc);
    }

    /* Kontrol eksekusi per atlet: selalu terlihat di baris atletnya,
       bukan tersembunyi sampai kursor menyentuh nama. */
    .tournament-bracket-page .slot-execute {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
        margin-top: 5px;
    }

    .tournament-bracket-page .slot-execute select,
    .tournament-bracket-page .slot-execute input {
        min-width: 0;
        padding: 3px 5px;
        border: 1.5px solid var(--border-soft, #dce7f2);
        border-radius: var(--radius-sm, 12px);
        background: var(--bg-surface, #ffffff);
        color: var(--text-primary, #1e293b);
        font: inherit;
        font-size: 0.66rem;
        font-weight: 700;
    }

    .tournament-bracket-page .slot-execute select {
        max-width: 118px;
    }

    .tournament-bracket-page .slot-execute input.slot-place-input {
        width: 54px;
    }

    .tournament-bracket-page .slot-execute input.slot-time-input {
        width: 70px;
    }

    .tournament-bracket-page .slot-quick {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 4px;
    }

    .tournament-bracket-page .slot-execute-note {
        display: block;
        margin-top: 3px;
        color: var(--text-secondary, #475569);
        font-size: 0.62rem;
        font-weight: 700;
    }

    .tournament-bracket-page .heat-box-note {
        margin: 0;
        padding: 6px 10px;
        border-top: 2px dashed var(--border-soft, #dce7f2);
        background: var(--bg-soft-sky, #eef9ff);
        color: var(--text-secondary, #475569);
        font-size: 0.66rem;
        font-weight: 700;
        line-height: 1.45;
    }

    .tournament-bracket-page .bracket-prepare-note {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 8px;
    }

    .tournament-bracket-page .bracket-stage-action {
        display: grid;
        gap: 6px;
        margin-bottom: 24px;
        padding: 10px 14px;
        border: 2.5px dashed var(--border-ink, #2b2d42);
        border-radius: var(--radius-md, 18px);
        background: var(--bg-soft-sky, #eef9ff);
        color: var(--text-secondary, #475569);
        font-size: 0.68rem;
        font-weight: 700;
        line-height: 1.4;
    }

    .tournament-bracket-page .bracket-stage-action p {
        margin: 0;
    }

    .tournament-bracket-page .execute-heat-btn {
        margin: 6px 8px 8px;
    }

    .tournament-bracket-page .execute-heat-btn {
        padding: 5px 10px;
        border: 2px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--grad-sunny, linear-gradient(135deg, #ffd23f, #ff6b35));
        box-shadow: 0 2px 0 var(--border-ink, #2b2d42);
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: 0.66rem;
        font-weight: 800;
        cursor: pointer;
    }

    .tournament-bracket-page .execute-heat-btn:hover {
        transform: translateY(-1px);
        box-shadow: var(--shadow-sticker-sm, 0 3px 0 #2b2d42);
    }

    .tournament-bracket-page .bracket-mobile-hint span {
        display: inline-block;
        padding: 5px 14px;
        border: 2px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--bg-soft-sky, #eef9ff);
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: var(--text-xs, 0.78rem);
        font-weight: 700;
    }

    /* Area geser horizontal untuk layar kecil. */
    .tournament-bracket-page .bracket-scroll-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding: clamp(8px, 1.4vw, 20px);
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-lg, 26px);
        background: var(--bg-surface, #ffffff);
        box-shadow: var(--shadow-card, 0 8px 20px -6px rgba(43, 45, 66, 0.1));
    }

    .tournament-bracket-page .bracket-scroll-wrapper::-webkit-scrollbar {
        height: 10px;
    }

    .tournament-bracket-page .bracket-scroll-wrapper::-webkit-scrollbar-track {
        border-radius: 4px;
        background: var(--border-soft, #dce7f2);
    }

    .tournament-bracket-page .bracket-scroll-wrapper::-webkit-scrollbar-thumb {
        border-radius: 4px;
        background: var(--color-sky, #3bceac);
    }

    .tournament-bracket-page .bracket-scroll-wrapper::-webkit-scrollbar-thumb:hover {
        background: var(--color-sky-deep, #22a689);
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

    /* Kartu pengaturan di atas tiap babak. */
    .tournament-bracket-page .stage-settings {
        margin-bottom: 24px;
        padding: 12px 14px;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-md, 18px);
        background: var(--bg-surface, #ffffff);
        box-shadow: var(--shadow-sticker-sm, 0 3px 0 #2b2d42);
    }

    .tournament-bracket-page .stage-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 2px dashed var(--border-soft, #dce7f2);
    }

    .tournament-bracket-page .stage-title {
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: var(--text-sm, 0.92rem);
        font-weight: 800;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }

    .tournament-bracket-page .stage-badge {
        padding: 3px 9px;
        border: 2px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--color-lemon, #ffd23f);
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: 0.62rem;
        font-weight: 800;
        text-transform: uppercase;
    }

    .tournament-bracket-page .stage-badge.skipped {
        border-style: dashed;
        background: var(--bg-surface, #ffffff);
        color: var(--text-secondary, #475569);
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
        color: var(--text-secondary, #475569);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: 0.68rem;
        font-weight: 700;
    }

    .tournament-bracket-page .setting-field input,
    .tournament-bracket-page .setting-field select {
        width: 100%;
        min-width: 0;
        padding: 5px 8px;
        border: 2px solid var(--border-soft, #dce7f2);
        border-radius: var(--radius-sm, 12px);
        background: var(--bg-canvas, #fffdf7);
        color: var(--text-primary, #1e293b);
        font-family: var(--font-body, 'Nunito', ui-rounded, sans-serif);
        font-size: 0.78rem;
        font-weight: 700;
    }

    .tournament-bracket-page .setting-field input:focus,
    .tournament-bracket-page .setting-field select:focus {
        border-color: var(--color-sky-blue, #38bdf8);
        outline: none;
        box-shadow: var(--shadow-focus, 0 0 0 4px rgba(56, 189, 248, 0.45));
    }

    .tournament-bracket-page .setting-field input:disabled,
    .tournament-bracket-page .setting-field select:disabled {
        border-color: var(--border-soft, #dce7f2);
        background: var(--bg-surface, #ffffff);
        color: var(--text-secondary, #475569);
        cursor: not-allowed;
        opacity: 0.75;
    }

    .tournament-bracket-page .stage-summary {
        padding-top: 6px;
        border-top: 2px dashed var(--border-soft, #dce7f2);
        color: var(--text-secondary, #475569);
        font-size: 0.68rem;
        font-weight: 700;
        line-height: 1.35;
    }

    .tournament-bracket-page .stage-column.is-skipped .stage-settings {
        border-style: dashed;
        background: var(--bg-canvas, #fffdf7);
        box-shadow: none;
    }

    .tournament-bracket-page .stage-column.is-skipped .heats-list {
        opacity: 0.55;
    }

    .tournament-bracket-page .stage-column.is-skipped .heat-box {
        border-style: dashed;
    }

    /* Daftar kotak heat dan baris peserta. */
    .tournament-bracket-page .heats-list {
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        justify-content: space-around;
        gap: 20px;
    }

    .tournament-bracket-page .heat-box {
        position: relative;
        overflow: hidden;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-sm, 12px);
        background: var(--bg-surface, #ffffff);
        box-shadow: 0 2px 0 var(--border-soft, #dce7f2);
    }

    .tournament-bracket-page .heat-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        padding: 5px 10px;
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.3px;
    }

    /* Warna kepala heat dibedakan per tahap supaya piramid terasa ceria. */
    .tournament-bracket-page .stage-column[data-stage='penyisihan'] .heat-header {
        background: var(--grad-sky-roll, linear-gradient(135deg, #38bdf8, #3bceac));
    }

    .tournament-bracket-page .stage-column[data-stage='perempatfinal'] .heat-header {
        background: var(--grad-sunny, linear-gradient(135deg, #ffd23f, #ff6b35));
    }

    .tournament-bracket-page .stage-column[data-stage='semifinal'] .heat-header {
        background: var(--grad-berry-pop, linear-gradient(135deg, #ff4d8d, #8338ec));
        color: var(--text-inverse, #ffffff);
    }

    .tournament-bracket-page .stage-column[data-stage='final'] .heat-header {
        background: var(--color-lemon, #ffd23f);
    }

    .tournament-bracket-page .stage-column.is-skipped .heat-header {
        background: var(--border-soft, #dce7f2);
        color: var(--text-secondary, #475569);
    }

    .tournament-bracket-page .heat-header span.quota {
        font-size: 0.64rem;
        font-weight: 700;
    }

    .tournament-bracket-page .heat-slots {
        display: flex;
        flex-direction: column;
    }

    .tournament-bracket-page .slot-row {
        display: flex;
        align-items: center;
        min-height: 38px;
        gap: 6px;
        padding: 3px 8px;
        border-bottom: 1.5px dashed var(--border-soft, #dce7f2);
        background: var(--bg-surface, #ffffff);
    }

    .tournament-bracket-page .slot-row:last-child {
        border-bottom: none;
    }

    .tournament-bracket-page .slot-row.is-qualified {
        background: var(--bg-soft-lemon, #fff8dc);
    }

    .tournament-bracket-page .slot-row.is-empty {
        background: var(--bg-canvas, #fffdf7);
        color: var(--text-secondary, #475569);
    }

    .tournament-bracket-page .slot-num {
        width: 18px;
        flex-shrink: 0;
        color: var(--text-secondary, #475569);
        font-size: 0.7rem;
        font-weight: 800;
    }

    .tournament-bracket-page .slot-bib {
        flex-shrink: 0;
        min-width: 30px;
        padding: 2px 7px;
        border: 1.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--color-lemon, #ffd23f);
        color: var(--text-primary, #1e293b);
        font-size: 0.62rem;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
        text-align: center;
    }

    .tournament-bracket-page .slot-name {
        flex: 1;
        min-width: 0;
        color: var(--text-primary, #1e293b);
        font-size: 0.78rem;
        font-weight: 700;
        overflow-wrap: anywhere;
        position: relative;
    }

    .tournament-bracket-page .slot-name.is-empty {
        color: var(--text-secondary, #475569);
        font-weight: 500;
    }

    /* Tombol kecil di bagan memakai warna tema Ceria yang terbaca di
       latar terang, bukan warna templat gelap dari event-race.css. */
    .tournament-bracket-page .bracket-btn-small {
        padding: 3px 8px;
        border: 2px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--bg-surface, #ffffff);
        box-shadow: none;
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: 0.62rem;
        font-weight: 800;
    }

    .tournament-bracket-page .bracket-btn-small:hover {
        background: var(--bg-soft-lemon, #fff8dc);
        box-shadow: none;
    }

    .tournament-bracket-page .slot-place {
        flex-shrink: 0;
        color: var(--color-coral-deep, #e04f1b);
        font-size: 0.64rem;
        font-weight: 800;
    }

    .tournament-bracket-page .qualify-mark {
        flex-shrink: 0;
        padding: 3px 8px;
        border: 1.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--color-sky, #3bceac);
        color: var(--text-primary, #1e293b);
        font-size: 0.62rem;
        font-weight: 800;
        white-space: nowrap;
    }

    /* Kolom podium juara. */
    .tournament-bracket-page .podium-column {
        flex: 1.2 1 0;
        min-width: 0;
    }

    .tournament-bracket-page .podium-header-card {
        margin-bottom: 24px;
        padding: 12px;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-md, 18px);
        background: var(--grad-sunny, linear-gradient(135deg, #ffd23f, #ff6b35));
        box-shadow: var(--shadow-sticker-sm, 0 3px 0 #2b2d42);
        color: var(--text-primary, #1e293b);
        text-align: center;
    }

    .tournament-bracket-page .podium-header-card h2 {
        margin: 0;
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: var(--text-sm, 0.95rem);
        font-weight: 800;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }

    .tournament-bracket-page .podium-header-card p {
        margin: 3px 0 0;
        color: var(--text-primary, #1e293b);
        font-size: 0.7rem;
        font-weight: 700;
        opacity: 0.8;
    }

    .tournament-bracket-page .podium-stage-area {
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        justify-content: center;
    }

    .tournament-bracket-page .podium-wrapper-box {
        padding: 18px 12px 14px;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-lg, 26px);
        background: var(--bg-surface, #ffffff);
        box-shadow: var(--shadow-sticker-sm, 0 3px 0 #2b2d42);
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
        margin-bottom: 6px;
        padding: 6px 5px;
        border: 2px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-sm, 12px);
        background: var(--bg-surface, #ffffff);
        text-align: center;
    }

    .tournament-bracket-page .podium-pedestal.rank-1 .podium-name-card {
        background: var(--bg-soft-lemon, #fff8dc);
    }

    .tournament-bracket-page .podium-pedestal.rank-2 .podium-name-card {
        background: var(--bg-soft-sky, #eef9ff);
    }

    .tournament-bracket-page .podium-pedestal.rank-3 .podium-name-card {
        background: #ffe8dd;
    }

    .tournament-bracket-page .podium-medal {
        display: block;
        margin-bottom: 3px;
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: 0.64rem;
        font-weight: 800;
        text-transform: uppercase;
    }

    .tournament-bracket-page .podium-name {
        display: block;
        min-height: 18px;
        border-bottom: 2px dashed var(--border-soft, #dce7f2);
        color: var(--text-primary, #1e293b);
        font-size: 0.74rem;
        font-weight: 800;
        overflow-wrap: anywhere;
    }

    .tournament-bracket-page .podium-name.is-empty {
        color: var(--text-secondary, #475569);
        font-weight: 500;
    }

    .tournament-bracket-page .podium-bib {
        display: inline-block;
        margin-top: 3px;
        color: var(--text-secondary, #475569);
        font-size: 0.6rem;
        font-weight: 700;
    }

    .tournament-bracket-page .podium-block {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 100%;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-bottom-width: 4px;
        border-radius: var(--radius-sm, 12px) var(--radius-sm, 12px) 0 0;
        color: var(--text-primary, #1e293b);
        font-weight: 900;
    }

    .tournament-bracket-page .podium-pedestal.rank-1 .podium-block {
        height: 112px;
        background: var(--color-lemon, #ffd23f);
    }

    .tournament-bracket-page .podium-pedestal.rank-2 .podium-block {
        height: 82px;
        background: var(--border-soft, #dce7f2);
    }

    .tournament-bracket-page .podium-pedestal.rank-3 .podium-block {
        height: 62px;
        background: var(--color-coral, #ff6b35);
    }

    .tournament-bracket-page .podium-block .rank-num {
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: 1.35rem;
        line-height: 1;
    }

    .tournament-bracket-page .podium-block .rank-label {
        margin-top: 3px;
        font-size: 0.6rem;
        letter-spacing: 0.4px;
        text-transform: uppercase;
    }

    .tournament-bracket-page .podium-extra {
        display: grid;
        gap: 4px;
        margin: 12px 0 0;
        padding: 0;
        list-style: none;
        font-size: 0.7rem;
    }

    .tournament-bracket-page .podium-extra li {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 8px;
        border: 2px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-pill, 999px);
        background: var(--bg-surface, #ffffff);
    }

    .tournament-bracket-page .podium-footer-note {
        margin-top: 12px;
        padding-top: 8px;
        border-top: 2px dashed var(--border-soft, #dce7f2);
        color: var(--text-secondary, #475569);
        font-size: 0.68rem;
        text-align: center;
        line-height: 1.35;
    }

    .tournament-bracket-page .bracket-empty-state {
        padding: 48px 16px;
        border: 2.5px dashed var(--border-ink, #2b2d42);
        border-radius: var(--radius-lg, 26px);
        background: var(--bg-soft-sky, #eef9ff);
        text-align: center;
    }

    .tournament-bracket-page .bracket-empty-state span {
        display: block;
        margin-bottom: 8px;
        font-size: 2.6rem;
    }

    .tournament-bracket-page .bracket-empty-state h3 {
        margin: 0 0 6px;
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: var(--text-lg, 1rem);
        font-weight: 800;
    }

    .tournament-bracket-page .bracket-empty-state p {
        margin: 0;
        color: var(--text-secondary, #475569);
        font-size: var(--text-xs, 0.82rem);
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
            margin-bottom: 14px;
            padding: 8px 9px;
            box-shadow: 0 2px 0 var(--border-ink, #2b2d42);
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
            padding: 1px 4px;
            font-size: 0.58rem;
        }

        .tournament-bracket-page .slot-name {
            font-size: 0.72rem;
        }

        .tournament-bracket-page .podium-header-card {
            margin-bottom: 14px;
            padding: 8px;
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
        {{-- Susun peserta langsung dari bagan: halaman ini menjalankan
             seluruh alur perlombaan (susun, siapkan, eksekusi, lanjut
             babak) tanpa mampir ke halaman lain. --}}
        @if ($canBuildHeats)
            <div class="bracket-release-bar">
                <div class="bracket-release-copy">
                    <strong>Susun peserta {{ $category }} · {{ $race }}</strong>
                    <span>Atlet dikelompokkan ke heat dan grup sesuai pengaturan babak. Setelah tersusun, tekan “Siapkan peserta” pada grupnya di bagan ini untuk membuka tombol eksekusi atlet.</span>
                </div>
                <form method="POST" action="{{ route('owner.events.race.heats.build', $event) }}" data-confirm="Susun peserta {{ $category }} · {{ $race }} sekarang?">
                    @csrf
                    <input type="hidden" name="kategori" value="{{ $category }}">
                    <input type="hidden" name="mata_lomba" value="{{ $race }}">
                    <button type="submit" class="bracket-btn bracket-btn-primary">Susun peserta</button>
                </form>
            </div>
        @endif

        @if (session('status'))
            <p class="bracket-empty-note" role="status">{{ session('status') }}</p>
        @endif

        @if (session('warnings'))
            <div class="bracket-settings-errors" role="alert">
                <strong>Perlu dibaca panitia.</strong>
                <ul>
                    @foreach (session('warnings', []) as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif

    @if ($canManage && $errors->any())
        <div class="bracket-settings-errors" role="alert">
            <strong>Ada yang belum bisa disimpan.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $hasBracketData && ! $canManage)
        {{-- Peserta belum punya apa pun untuk dilihat. --}}
        <div class="bracket-empty-state">
            <span>🏆</span>
            <h3>Belum ada peserta</h3>
            <p>Belum ada atlet yang sudah dikategorikan untuk {{ $category }} · {{ $race }}.</p>
        </div>
    @else
        @if (! $hasBracketData)
            <p class="bracket-empty-note">Belum ada peserta untuk {{ $category }} · {{ $race }}. Pengaturan babak tetap bisa diubah di kartu tiap babak.</p>
        @endif

        @if ($canManage)
            {{-- Field di tiap kartu memakai form eksternal agar tidak bercampur
                 dengan form eksekusi per heat. --}}
            <form id="bracket-settings-form" method="POST" action="{{ route('owner.events.race.bracket.settings', $event) }}" class="bracket-settings-form">
                @csrf
                <input type="hidden" name="kategori" value="{{ $category }}">
                <input type="hidden" name="mata_lomba" value="{{ $race }}">
                <input type="hidden" name="gender" value="{{ $gender }}">
            </form>
        @endif

        {{-- Toolbar ringan: sistem nilai, simpan pengaturan, dan cetak. --}}
        <div class="bracket-toolbar">
            <div class="bracket-global-control">
                <span>{{ $setting->stageLabel() }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $currentSystem ? $systems[$currentSystem] : $systems['qualification'] }}</span>
            </div>
            @if ($canManage)
                <div class="bracket-system-field">
                    <label for="bracket-system">Sistem nilai</label>
                    <select id="bracket-system" form="bracket-settings-form" name="system">
                        @foreach ($systems as $value => $label)
                            <option value="{{ $value }}" @selected($currentSystem === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" form="bracket-settings-form" class="bracket-btn bracket-btn-primary">Simpan pengaturan</button>
            @endif
            <button type="button" class="bracket-btn" onclick="window.print()">Cetak / PDF</button>
        </div>

        <div class="bracket-mobile-hint">
            <span>⇄ Geser bagan ke kiri / kanan untuk melihat seluruh babak piramid di layar HP</span>
        </div>

        {{-- Kartu bagan: empat kolom babak + kolom podium juara. --}}
        <div class="bracket-scroll-wrapper">
            <div class="bracket-board" id="bracketBoard">
                <svg class="connector-svg" id="connectorSvg" aria-hidden="true"></svg>

                @php
                    $stageConfig = collect($stageSettings)->keyBy('key');
                @endphp

                @foreach ($columns as $column)
                    <section class="stage-column {{ $column['is_used'] ? '' : 'is-skipped' }}" data-stage="{{ $column['key'] }}" data-effective-mode="{{ ! $column['is_used'] ? 'skip' : ($column['is_podium_round'] ? 'podium' : 'normal') }}">
                        {{-- Pengaturan langsung di kartu babak: mode, orang per heat, lolos. --}}
                        @php
                            $config = $stageConfig[$column['key']];
                        @endphp
                        <div class="stage-settings">
                            <div class="stage-title-bar">
                                <span class="stage-title">{{ $column['label'] }}</span>
                                <span class="stage-badge {{ $column['is_used'] ? '' : 'skipped' }}">{{ $column['badge'] }}</span>
                            </div>
                            <div class="setting-grid">
                                <div class="setting-field full-width">
                                    <label>Mode</label>
                                    <select form="bracket-settings-form" name="stages[{{ $column['key'] }}][mode]" aria-label="Mode {{ $column['label'] }}" @disabled(! $canManage)>
                                        @foreach ($modes as $value => $label)
                                            <option value="{{ $value }}" @selected($config['mode'] === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="setting-field">
                                    <label>Orang/heat</label>
                                    <input type="number" form="bracket-settings-form" name="stages[{{ $column['key'] }}][per_heat]" value="{{ $config['per_heat'] }}" min="1" max="50" aria-label="Orang per heat {{ $column['label'] }}" @disabled(! $canManage)>
                                </div>
                                <div class="setting-field">
                                    <label>Lolos</label>
                                    <input type="number" form="bracket-settings-form" name="stages[{{ $column['key'] }}][advance]" value="{{ $config['advance'] }}" min="1" max="50" aria-label="Yang lolos {{ $column['label'] }}" @disabled(! $canManage)>
                                </div>
                            </div>
                            <div class="stage-summary">{{ $column['summary'] }}</div>
                        </div>

                        @if ($canManage && ($column['advance_action'] ?? null))
                            {{-- Tahap ini belum tersusun: susun dari bagan ini
                                 begitu tahap sebelumnya selesai, tanpa halaman lain. --}}
                            <div class="bracket-stage-action">
                                <p>{{ $column['advance_action']['done'] }}/{{ $column['advance_action']['total'] }} heat {{ $column['advance_action']['previous_label'] }} selesai.</p>
                                <form method="POST" action="{{ route('owner.events.race.advance', $event) }}" data-confirm="Susun {{ $column['advance_action']['label'] }} untuk {{ $category }} · {{ $race }}?">
                                    @csrf
                                    <input type="hidden" name="kategori" value="{{ $category }}">
                                    <input type="hidden" name="mata_lomba" value="{{ $race }}">
                                    <input type="hidden" name="stage" value="{{ $column['advance_action']['stage'] }}">
                                    <button type="submit" class="bracket-btn bracket-btn-primary" @disabled(! $column['advance_action']['can_advance'])>Susun {{ $column['advance_action']['label'] }}</button>
                                </form>
                                @unless ($column['advance_action']['can_advance'])
                                    <span>Selesaikan dulu semua heat {{ $column['advance_action']['previous_label'] }} untuk membuka tombol ini.</span>
                                @endunless
                            </div>
                        @endif

                        {{-- Kotak heat: baris peserta dan tanda lolos. --}}
                        <div class="heats-list">
                            @php
                                $shownPrepareGroups = [];
                            @endphp
                            @forelse ($column['heats'] as $heat)
                                <div class="heat-box">
                                    <div class="heat-header">
                                        <span>{{ $heat['label'] }}</span>
                                        <span class="quota">{{ $heat['quota'] }}</span>
                                    </div>
                                    @if ($canManage && $heat['id'] && ! ($heat['group_prepared'] ?? false) && $heat['group_id'] && ! in_array($heat['group_id'], $shownPrepareGroups, true))
                                        @php
                                            $shownPrepareGroups[] = $heat['group_id'];
                                        @endphp
                                        {{-- Gerbang yang sama dengan sebelumnya, kini di bagan
                                             ini sendiri: satu tombol per grup membuka eksekusi
                                             seluruh heat dalam grup tersebut. --}}
                                        <div class="heat-box-note bracket-prepare-note">
                                            <span>Grup heat ini belum disiapkan.</span>
                                            <form method="POST" action="{{ route('owner.events.race.group.prepare', [$event, $heat['group_id']]) }}">
                                                @csrf
                                                <button type="submit" class="bracket-btn bracket-btn-primary bracket-btn-small">Siapkan peserta</button>
                                            </form>
                                            <span>Tombol eksekusi atlet pada grup ini terbuka setelah ditekan.</span>
                                        </div>
                                    @endif
                                    {{-- Eksekusi heat menyatu dengan baris atletnya: dropdown
                                         status, posisi/waktu, dan tombol cepat selalu terlihat
                                         untuk pengelola pada slot yang sudah punya entry.
                                         Formulir Tunda terpisah di bawah (tidak boleh bersarang
                                         di dalam formulir eksekusi) dan ditautkan lewat form=. --}}
                                    @if ($canManage && $currentSystem && $heat['id'] && ($heat['group_prepared'] ?? false))
                                        <form method="POST" action="{{ route('owner.events.race.bracket.heat.update', [$event, $heat['id']]) }}" class="execute-heat-form {{ $heat['done'] ? 'is-done' : '' }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="stage" value="{{ $column['key'] }}">
                                    @endif
                                    <div class="heat-slots">
                                        @foreach ($heat['slots'] as $slot)
                                            <div @class(['slot-row', 'is-qualified' => $slot['qualified'], 'is-empty' => $slot['empty']]) data-race-bracket-slot>
                                                <span class="slot-num">{{ $slot['number'] }}.</span>
                                                @if ($slot['empty'])
                                                    <span class="slot-name is-empty">Menunggu peserta</span>
                                                @else
                                                    <span class="slot-bib">{{ $slot['bib'] ?: '?' }}</span>
                                                    <div class="slot-name">
                                                        {{ $slot['name'] }}
                                                        @if ($canManage && $currentSystem && $heat['id'] && ($heat['group_prepared'] ?? false) && $slot['entry_id'])
                                                            <div class="slot-execute">
                                                                <select id="status-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][status]" aria-label="Status {{ $slot['name'] }}">
                                                                    @foreach (['finished' => 'Finis', 'no_show' => 'Tidak muncul', 'dnf' => 'DNF', 'dsq' => 'DSQ', 'pending' => 'Ulangi'] as $value => $label)
                                                                        <option value="{{ $value }}" @selected($slot['status'] === $value)>{{ $label }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <input type="number" class="slot-place-input" id="place-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][place]" value="{{ $slot['status'] === 'finished' ? $slot['place'] : '' }}" min="1" max="99" placeholder="Posisi" aria-label="Posisi {{ $slot['name'] }}">
                                                                @if ($currentSystem === 'timer')
                                                                    <input type="text" class="slot-time-input" id="time-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][time]" value="{{ $slot['time'] }}" placeholder="Waktu" aria-label="Waktu {{ $slot['name'] }}">
                                                                @else
                                                                    <span class="slot-place">{{ $slot['status'] === 'finished' && $slot['points'] ? $slot['points'].' poin' : '?' }}</span>
                                                                @endif
                                                            </div>
                                                            <div class="slot-quick">
                                                                <button type="button" class="bracket-btn bracket-btn-small" data-race-quick="win" data-entry-id="{{ $slot['entry_id'] }}" aria-label="Set status finis {{ $slot['name'] }}">Finis</button>
                                                                <button type="button" class="bracket-btn bracket-btn-small" data-race-quick="no_show" data-entry-id="{{ $slot['entry_id'] }}" aria-label="Set status tidak muncul {{ $slot['name'] }}">Tidak muncul</button>
                                                                <button type="button" class="bracket-btn bracket-btn-small" data-race-quick="dnf" data-entry-id="{{ $slot['entry_id'] }}" aria-label="Set status DNF {{ $slot['name'] }}">DNF</button>
                                                                <button type="button" class="bracket-btn bracket-btn-small" data-race-quick="dsq" data-entry-id="{{ $slot['entry_id'] }}" aria-label="Set status DSQ {{ $slot['name'] }}">DSQ</button>
                                                                <button type="button" class="bracket-btn bracket-btn-small" data-race-quick="pending" data-entry-id="{{ $slot['entry_id'] }}" aria-label="Set status ulangi {{ $slot['name'] }}">Ulangi</button>
                                                                <button type="submit" class="bracket-btn bracket-btn-small" form="bracket-postpone-{{ $slot['entry_id'] }}" aria-label="Tunda {{ $slot['name'] }}">Tunda</button>
                                                            </div>
                                                        @elseif ($canManage && ! $slot['entry_id'])
                                                            <span class="slot-execute-note">Belum masuk heat — belum bisa dieksekusi dari bagan.</span>
                                                        @endif
                                                    </div>
                                                    @if ($slot['place'])
                                                        <span class="slot-place">#{{ $slot['place'] }}</span>
                                                    @elseif ($slot['qualified'])
                                                        <span class="qualify-mark">? Lolos</span>
                                                    @endif
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    @if ($canManage && $currentSystem && $heat['id'] && ($heat['group_prepared'] ?? false))
                                            <button type="submit" class="execute-heat-btn">Eksekusi heat</button>
                                        </form>
                                        @foreach ($heat['slots'] as $slot)
                                            @if ($slot['entry_id'])
                                                <form id="bracket-postpone-{{ $slot['entry_id'] }}" method="POST" action="{{ route('owner.events.race.entry.postpone', [$event, $slot['entry_id']]) }}" data-confirm="Tunda {{ $slot['name'] }}? Dia akan balapan di urutan paling akhir, dan atlet lain maju mengisi tempatnya.">
                                                    @csrf
                                                </form>
                                            @endif
                                        @endforeach
                                    @elseif ($canManage && ! $heat['id'])
                                        <p class="heat-box-note">Heat ini belum tersusun. Gunakan tombol susun di halaman bagan ini — “Susun peserta” untuk penyisihan, atau “Susun {{ $column['label'] }}” pada kartu babak ini.</p>
                                    @endif
                                </div>
                            @empty
                                @if ($column['is_used'])
                                    <div class="heat-box">
                                        <div class="heat-header">
                                            <span>MENUNGGU</span>
                                            <span class="quota">Belum ada peserta</span>
                                        </div>
                                        <div class="heat-slots">
                                            <div class="slot-row is-empty">
                                                <span class="slot-name is-empty">Belum ada peserta di babak ini.</span>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforelse
                        </div>
                    </section>
                @endforeach

                {{-- Kolom podium: Juara 2 kiri, Juara 1 tengah, Juara 3 kanan. --}}
                <section class="stage-column podium-column {{ $showsPodium ? '' : 'is-skipped' }}" data-stage="podium" data-effective-mode="podium_target">
                    {{-- Pengaturan podium sama dengan kartu tiap babak. --}}
                    @php
                        $podiumConfig = $stageConfig['podium'];
                    @endphp
                    <div class="stage-settings">
                        <div class="stage-title-bar">
                            <span class="stage-title">Podium</span>
                            <span class="stage-badge {{ $podiumConfig['mode'] === 'skip' ? 'skipped' : '' }}">{{ $modes[$podiumConfig['mode']] ?? 'Normal' }}</span>
                        </div>
                        <div class="setting-grid">
                            <div class="setting-field full-width">
                                <label>Mode</label>
                                <select form="bracket-settings-form" name="stages[podium][mode]" aria-label="Mode Podium" @disabled(! $canManage)>
                                    @foreach ($modes as $value => $label)
                                        <option value="{{ $value }}" @selected($podiumConfig['mode'] === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="setting-field">
                                <label>Orang/heat</label>
                                <input type="number" form="bracket-settings-form" name="stages[podium][per_heat]" value="{{ $podiumConfig['per_heat'] }}" min="1" max="50" aria-label="Orang per heat Podium" @disabled(! $canManage)>
                            </div>
                            <div class="setting-field">
                                <label>Lolos</label>
                                <input type="number" form="bracket-settings-form" name="stages[podium][advance]" value="{{ $podiumConfig['advance'] }}" min="1" max="50" aria-label="Yang lolos Podium" @disabled(! $canManage)>
                            </div>
                        </div>
                        <div class="stage-summary">Podium adalah tujuan akhir; angka per heat/lolos tidak menambah babak setelahnya.</div>
                    </div>
                    <div class="podium-header-card">
                        <h2>🏆 Podium Juara</h2>
                        <p>Klasemen akhir {{ $setting->champion_count }} juara</p>
                    </div>
                    @if ($showsPodium)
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
                    @endif
                </section>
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

        // Warna garis mengikuti token tema (Ceria memakai biru-tinta),
        // dengan cadangan warna netral bila token tidak tersedia.
        const inkColor = getComputedStyle(document.documentElement)
            .getPropertyValue('--border-ink')
            .trim() || '#2b2d42';

        function createSvgLine(x1, y1, x2, y2) {
            const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
            line.setAttribute('x1', x1);
            line.setAttribute('y1', y1);
            line.setAttribute('x2', x2);
            line.setAttribute('y2', y2);
            line.setAttribute('stroke', inkColor);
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
