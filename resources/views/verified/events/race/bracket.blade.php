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

    .tournament-bracket-page .bracket-btn-danger {
        border-color: var(--status-error, #ef4444);
        background: var(--status-error-bg, #fee2e2);
        color: var(--status-error, #ef4444);
    }

    .tournament-bracket-page .bracket-btn-danger:hover {
        background: var(--status-error-bg, #fee2e2);
        color: var(--status-error, #ef4444);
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

    /* Field eksekusi atlet disiapkan tersembunyi di barisnya; keputusan
       diambil dari modal yang dibuka dengan mengklik nama atlet. */
    .tournament-bracket-page .slot-execute {
        display: none;
    }

    .tournament-bracket-page .slot-name-button {
        background: none;
        border: 0;
        padding: 0;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }

    .tournament-bracket-page .slot-name-button:hover {
        text-decoration: underline;
        text-underline-offset: 2px;
    }

    .tournament-bracket-page .slot-name-button:focus-visible {
        outline: 2px solid var(--color-sky-blue, #38bdf8);
        outline-offset: 2px;
        border-radius: 4px;
    }

    .tournament-bracket-page .bracket-athlete-dialog {
        width: min(480px, calc(100vw - 32px));
        padding: 0;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-lg, 26px);
        background: var(--bg-surface, #ffffff);
        color: var(--text-primary, #1e293b);
        box-shadow: var(--shadow-card, 0 12px 32px rgba(43, 45, 66, 0.28));
    }

    .tournament-bracket-page .bracket-athlete-dialog::backdrop {
        background: rgba(43, 45, 66, 0.45);
    }

    .tournament-bracket-page .bracket-dialog-body {
        display: grid;
        gap: 14px;
        padding: 22px;
    }

    .tournament-bracket-page .bracket-dialog-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }

    .tournament-bracket-page .bracket-dialog-header h2 {
        margin: 4px 0 4px;
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: 1.15rem;
        font-weight: 800;
        overflow-wrap: break-word;
    }

    .tournament-bracket-page .bracket-dialog-header p {
        margin: 0;
        color: var(--text-secondary, #475569);
        font-size: 0.78rem;
        line-height: 1.45;
    }

    .tournament-bracket-page .bracket-dialog-close {
        flex-shrink: 0;
        padding: 5px 12px;
    }

    .tournament-bracket-page .bracket-dialog-fields {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .tournament-bracket-page .bracket-dialog-field {
        display: grid;
        gap: 4px;
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-size: 0.72rem;
        font-weight: 700;
    }

    /* Field modal mengikuti sistem aktif: yang tidak relevan disembunyikan
       penuh (display:grid di atas tidak boleh mengalahkan atribut hidden). */
    .tournament-bracket-page .bracket-dialog-field[hidden] {
        display: none !important;
    }

    .tournament-bracket-page .bracket-dialog-field input {
        width: 100%;
        min-width: 0;
        padding: 8px 10px;
        border: 2px solid var(--border-soft, #dce7f2);
        border-radius: var(--radius-sm, 12px);
        background: var(--bg-surface, #ffffff);
        color: var(--text-primary, #1e293b);
        font: inherit;
        font-size: 0.82rem;
        font-weight: 700;
    }

    /* Waktu finis sistem timer: jam : menit : detik : milidetik. */
    .tournament-bracket-page .bracket-time-field {
        grid-column: 1 / -1;
    }

    .tournament-bracket-page .bracket-time-inputs {
        display: grid;
        grid-template-columns: 1fr auto 1fr auto 1fr auto 1.4fr;
        align-items: center;
        gap: 6px;
    }

    .tournament-bracket-page .bracket-time-inputs input {
        text-align: center;
        font-variant-numeric: tabular-nums;
        letter-spacing: 0.04em;
    }

    .tournament-bracket-page .bracket-time-separator {
        color: var(--text-secondary, #475569);
        font-weight: 800;
    }

    .tournament-bracket-page .bracket-dialog-error {
        margin: 0;
        padding: 9px 12px;
        border: 2px solid var(--status-error, #ef4444);
        border-radius: var(--radius-sm, 12px);
        background: var(--status-error-bg, #fee2e2);
        color: var(--status-error, #ef4444);
        font-size: 0.74rem;
        font-weight: 700;
        line-height: 1.45;
    }

    .tournament-bracket-page .bracket-dialog-actions {
        display: grid;
        gap: 8px;
    }

    .tournament-bracket-page .bracket-dialog-action {
        display: grid;
        gap: 2px;
        width: 100%;
        padding: 10px 14px;
        border: 2.5px solid var(--border-ink, #2b2d42);
        border-radius: var(--radius-md, 18px);
        background: var(--bg-surface, #ffffff);
        box-shadow: var(--shadow-sticker-sm, 0 3px 0 #2b2d42);
        color: var(--text-primary, #1e293b);
        font-family: var(--font-display, 'Fredoka', ui-rounded, sans-serif);
        font-weight: 800;
        text-align: left;
        cursor: pointer;
    }

    .tournament-bracket-page .bracket-dialog-action small {
        font-family: var(--font-body, 'Nunito', ui-rounded, sans-serif);
        font-size: 0.68rem;
        font-weight: 600;
        color: var(--text-secondary, #475569);
    }

    .tournament-bracket-page .bracket-dialog-action:hover,
    .tournament-bracket-page .bracket-dialog-action:focus-visible {
        background: var(--bg-soft-lemon, #fff8dc);
    }

    .tournament-bracket-page .bracket-dialog-action.is-finished {
        background: var(--grad-sunny, linear-gradient(135deg, #ffd23f, #ff6b35));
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

    /* Papan bagan tidak dipaksa muat satu layar: lebar minimumnya dijaga
       supaya nama atlet dan kontrolnya tetap terbaca saat layar di-zoom
       atau sempit, dan pembungkusnya digeser kiri-kanan. */
    .tournament-bracket-page .bracket-board {
        position: relative;
        display: flex;
        align-items: stretch;
        width: 100%;
        min-width: 1400px;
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
        flex-wrap: wrap;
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
        flex: 1 1 84px;
        min-width: 84px;
        color: var(--text-primary, #1e293b);
        font-size: 0.78rem;
        font-weight: 700;
        overflow-wrap: break-word;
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
        overflow-wrap: break-word;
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
            overflow-wrap: break-word;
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

        .tournament-bracket-page .bracket-board {
            min-width: 0;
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

        {{-- Toolbar ringan: sistem nilai, reset, dan cetak. Pengaturan
             tersimpan otomatis saat diubah (script di bawah modal). --}}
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
                <form method="POST" action="{{ route('owner.events.race.heats.reset', $event) }}" onsubmit="return confirm('Reset seluruh susunan dan hasil untuk kategori dan mata lomba ini? Semua hasil yang sudah dieksekusi akan dihapus dan tidak bisa dikembalikan. Pengaturan babak tetap tersimpan.')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="kategori" value="{{ $category }}">
                    <input type="hidden" name="mata_lomba" value="{{ $race }}">
                    <button type="submit" class="bracket-btn bracket-btn-danger">Reset Susunan dan Hasil</button>
                </form>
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

                        {{-- Kotak heat: baris peserta dan tanda lolos. --}}
                        <div class="heats-list">
                            @forelse ($column['heats'] as $heat)
                                <div class="heat-box">
                                    <div class="heat-header">
                                        <span>{{ $heat['label'] }}</span>
                                        <span class="quota">{{ $heat['quota'] }}</span>
                                    </div>
                                    {{-- Nama atlet adalah tombolnya: klik membuka modal
                                         keputusan. Field status/posisi/waktu di baris atlet
                                         disiapkan tersembunyi untuk dikirim formulir heat. --}}
                                    @if ($canManage && $currentSystem && $heat['id'])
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
                                                    @if ($canManage && $currentSystem && $heat['id'] && $slot['entry_id'])
                                                        <button type="button" class="slot-name slot-name-button" data-bracket-athlete data-athlete-name="{{ $slot['name'] }}" data-heat-label="{{ $heat['label'] }} · {{ $column['label'] }}" data-bib="{{ $slot['bib'] ?: '' }}" data-points="{{ $slot['points'] }}" data-heat-size="{{ count($heat['slots']) }}" aria-haspopup="dialog" aria-controls="bracketAthleteDialog" aria-label="Ubah keputusan {{ $slot['name'] }}">{{ $slot['name'] }}</button>
                                                        <div class="slot-execute">
                                                            <select id="status-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][status]" aria-label="Status {{ $slot['name'] }}" tabindex="-1">
                                                                @foreach (['finished' => 'Finis', 'no_show' => 'Tidak Muncul', 'dnf' => 'Tidak Menyelesaikan Perlombaan', 'dsq' => 'Diskualifikasi', 'pending' => 'Ulangi Keputusan'] as $value => $label)
                                                                    <option value="{{ $value }}" @selected($slot['status'] === $value)>{{ $label }}</option>
                                                                @endforeach
                                                            </select>
                                                            @if ($currentSystem === 'qualification')
                                                                <input type="number" class="slot-place-input" id="place-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][place]" value="{{ $slot['status'] === 'finished' ? $slot['place'] : '' }}" min="1" max="99" placeholder="Posisi" aria-label="Posisi {{ $slot['name'] }}" tabindex="-1">
                                                            @elseif ($currentSystem === 'points')
                                                                <input type="number" class="slot-points-input" id="points-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][points]" value="{{ $slot['status'] === 'finished' ? $slot['points'] : '' }}" min="0" max="9999" placeholder="Poin" aria-label="Poin {{ $slot['name'] }}" tabindex="-1">
                                                            @endif
                                                            @if ($currentSystem === 'timer')
                                                                <input type="text" class="slot-time-input" id="time-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][time]" value="{{ $slot['time'] }}" placeholder="Waktu" aria-label="Waktu {{ $slot['name'] }}" tabindex="-1">
                                                            @endif
                                                        </div>
                                                    @else
                                                        <span class="slot-name">{{ $slot['name'] }}</span>
                                                    @endif
                                                    @if (! ($canManage && $currentSystem && $heat['id'] && $slot['entry_id']) && $canManage && ! $slot['entry_id'])
                                                        <span class="slot-execute-note">Belum masuk heat — simpan ulang pengaturan babak agar ikut tersusun.</span>
                                                    @endif
                                                    @if ($slot['place'])
                                                        <span class="slot-place">#{{ $slot['place'] }}</span>
                                                    @elseif ($slot['qualified'])
                                                        <span class="qualify-mark">? Lolos</span>
                                                    @endif
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    @if ($canManage && $currentSystem && $heat['id'])
                                        </form>
                                    @elseif ($canManage && ! $heat['id'])
                                        <p class="heat-box-note">Heat ini belum tersusun. Penyisihan tersusun otomatis saat pengaturan babak disimpan; tahap berikutnya tersusun otomatis dari hasil tahap sebelumnya yang sudah dieksekusi.</p>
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

    @if ($canManage)
        {{-- Satu modal bersama: dibuka dengan mengklik nama atlet, tombol
             eksekusinya memakai pilihan kata lengkap tanpa singkatan. --}}
        <dialog id="bracketAthleteDialog" class="bracket-athlete-dialog" data-system="{{ $currentSystem }}" data-timer="{{ $currentSystem === 'timer' ? '1' : '' }}" aria-labelledby="bracketAthleteDialogTitle" aria-describedby="bracketAthleteDialogMeta">
            <div class="bracket-dialog-body">
                <div class="bracket-dialog-header">
                    <div>
                        <span class="account-eyebrow">KEPUTUSAN ATLET</span>
                        <h2 id="bracketAthleteDialogTitle">Atlet</h2>
                        <p id="bracketAthleteDialogMeta"></p>
                        <p id="bracketAthleteDialogCurrent"></p>
                    </div>
                    <form method="dialog">
                        <button type="submit" class="bracket-btn bracket-btn-small bracket-dialog-close" aria-label="Tutup">Tutup</button>
                    </form>
                </div>

                <div class="bracket-dialog-fields">
                    @if ($currentSystem === 'qualification')
                        <label class="bracket-dialog-field" id="bracketDialogPlaceField">
                            Urutan Finis
                            <input type="number" id="bracketDialogPlace" min="1" max="99" inputmode="numeric" placeholder="1, 2, 3, …">
                        </label>
                    @elseif ($currentSystem === 'points')
                        <label class="bracket-dialog-field" id="bracketDialogPointsField">
                            Poin
                            <input type="number" id="bracketDialogPoints" min="0" max="9999" inputmode="numeric" placeholder="0, 5, 10, …">
                        </label>
                    @elseif ($currentSystem === 'timer')
                        <div class="bracket-dialog-field bracket-time-field" id="bracketDialogTimeField" role="group" aria-labelledby="bracketDialogTimeLabel">
                            <span id="bracketDialogTimeLabel">Waktu Finis · jam:menit:detik:milidetik</span>
                            <div class="bracket-time-inputs">
                                <input type="text" id="bracketDialogTimeHours" inputmode="numeric" maxlength="2" placeholder="00" aria-label="Jam">
                                <span class="bracket-time-separator" aria-hidden="true">:</span>
                                <input type="text" id="bracketDialogTimeMinutes" inputmode="numeric" maxlength="2" placeholder="00" aria-label="Menit">
                                <span class="bracket-time-separator" aria-hidden="true">:</span>
                                <input type="text" id="bracketDialogTimeSeconds" inputmode="numeric" maxlength="2" placeholder="00" aria-label="Detik">
                                <span class="bracket-time-separator" aria-hidden="true">:</span>
                                <input type="text" id="bracketDialogTimeMilliseconds" inputmode="numeric" maxlength="3" placeholder="000" aria-label="Milidetik">
                            </div>
                        </div>
                    @endif
                </div>

                <p class="bracket-dialog-error" id="bracketDialogError" role="alert" hidden></p>

                <div class="bracket-dialog-actions">
                    <button type="button" class="bracket-dialog-action is-finished" data-bracket-execute-status="finished">
                        <span>Tandai Finis</span>
                        <small>Atlet mencapai garis akhir.</small>
                    </button>
                    <button type="button" class="bracket-dialog-action" data-bracket-execute-status="no_show">
                        <span>Tandai Tidak Muncul</span>
                        <small>Atlet tidak datang atau tidak memulai perlombaan.</small>
                    </button>
                    <button type="button" class="bracket-dialog-action" data-bracket-execute-status="dnf">
                        <span>Tandai Tidak Menyelesaikan Perlombaan</span>
                        <small>Atlet berhenti di tengah perlombaan.</small>
                    </button>
                    <button type="button" class="bracket-dialog-action" data-bracket-execute-status="dsq">
                        <span>Tandai Diskualifikasi</span>
                        <small>Hasil atlet dibatalkan karena melanggar aturan.</small>
                    </button>
                    <button type="button" class="bracket-dialog-action" data-bracket-execute-status="pending">
                        <span>Ulangi Keputusan</span>
                        <small>Kembalikan atlet ke keadaan belum diputuskan.</small>
                    </button>
                </div>
            </div>
        </dialog>
    @endif
</main>

@if ($canManage)
<script>
    // Modal keputusan atlet: nama atlet adalah tombolnya. Script ini
    // sengaja inline di halaman bagan (mengikuti script penghubung di
    // bawah) supaya selalu ter-deploy bersama blade; bundle JS terpisah
    // tidak selalu dibangun ulang di server saat deploy.
    (function () {
        const bracketDialog = document.getElementById('bracketAthleteDialog');
        if (!(bracketDialog instanceof HTMLDialogElement)) {
            return;
        }

        const dialogTitle = document.getElementById('bracketAthleteDialogTitle');
        const dialogMeta = document.getElementById('bracketAthleteDialogMeta');
        const dialogCurrent = document.getElementById('bracketAthleteDialogCurrent');
        const dialogPlace = document.getElementById('bracketDialogPlace');
        const dialogPoints = document.getElementById('bracketDialogPoints');
        const dialogTimeField = document.getElementById('bracketDialogTimeField');
        const dialogTimeInputs = [
            document.getElementById('bracketDialogTimeHours'),
            document.getElementById('bracketDialogTimeMinutes'),
            document.getElementById('bracketDialogTimeSeconds'),
            document.getElementById('bracketDialogTimeMilliseconds'),
        ];
        const dialogError = document.getElementById('bracketDialogError');

        let activeForm = null;
        let activeSelect = null;
        let activePlace = null;
        let activePoints = null;
        let activeTime = null;

        const padTimePart = (value, length) => String(value).padStart(length, '0');

        // Waktu tersimpan di server berbentuk mm:ss.ddd (mis. "1:23.450").
        // Ubah ke milidetik agar bisa ditampilkan sebagai jam:menit:detik:milidetik.
        const storedTimeToMilliseconds = (raw) => {
            const match = /^(?:(\d+):)?([0-9]{1,2})(?:[.,](\d{1,3}))?$/.exec(raw.trim());
            if (!match) {
                return null;
            }
            const minutes = Number.parseInt(match[1] ?? '0', 10);
            const seconds = Number.parseInt(match[2], 10);
            const milliseconds = Number.parseInt((match[3] ?? '').padEnd(3, '0') || '0', 10);
            if (seconds > 59) {
                return null;
            }

            return ((minutes * 60) + seconds) * 1000 + milliseconds;
        };

        const fillDialogTime = (milliseconds) => {
            const parts = milliseconds === null
                ? ['', '', '', '']
                : [
                    padTimePart(Math.floor(milliseconds / 3600000), 2),
                    padTimePart(Math.floor((milliseconds % 3600000) / 60000), 2),
                    padTimePart(Math.floor((milliseconds % 60000) / 1000), 2),
                    padTimePart(milliseconds % 1000, 3),
                ];
            dialogTimeInputs.forEach((input, index) => {
                if (input instanceof HTMLInputElement) {
                    input.value = parts[index];
                }
            });
        };

        // Baca empat bagian waktu. Hasilnya { error, focus } bila belum sah,
        // atau { value } dalam bentuk mm:ss.ddd yang diterima server.
        const readDialogTime = () => {
            const numbers = dialogTimeInputs.map((input) => {
                if (!(input instanceof HTMLInputElement) || input.value.trim() === '') {
                    return 0;
                }

                return Number.parseInt(input.value.trim(), 10);
            });
            if (numbers.some((value) => !Number.isFinite(value))) {
                return { error: 'Waktu hanya boleh berisi angka.', focus: 0 };
            }
            if (numbers[1] > 59) {
                return { error: 'Menit maksimal 59.', focus: 1 };
            }
            if (numbers[2] > 59) {
                return { error: 'Detik maksimal 59.', focus: 2 };
            }
            if (numbers[3] > 999) {
                return { error: 'Milidetik maksimal 999.', focus: 3 };
            }

            const totalMilliseconds = ((numbers[0] * 3600 + numbers[1] * 60 + numbers[2]) * 1000) + numbers[3];
            if (totalMilliseconds <= 0) {
                return { error: 'Isi Waktu Finis atlet ini terlebih dahulu sebelum menandai finis.', focus: 0 };
            }

            const totalMinutes = Math.floor(totalMilliseconds / 60000);
            const seconds = Math.floor((totalMilliseconds % 60000) / 1000);
            const milliseconds = totalMilliseconds % 1000;

            return { value: totalMinutes + ':' + padTimePart(seconds, 2) + '.' + padTimePart(milliseconds, 3) };
        };

        dialogTimeInputs.forEach((input) => {
            if (!(input instanceof HTMLInputElement)) {
                return;
            }
            input.addEventListener('input', () => {
                input.value = input.value.replace(/\D+/g, '').slice(0, input.maxLength);
            });
        });

        const openDialog = () => {
            if (bracketDialog.open) {
                return;
            }
            if (typeof bracketDialog.showModal === 'function') {
                bracketDialog.showModal();
            } else {
                bracketDialog.setAttribute('open', '');
            }
        };

        const closeDialog = () => {
            if (bracketDialog.open) {
                bracketDialog.close();
            }
        };

        const freePlaceFor = (form, currentInput) => {
            const taken = new Set(
                Array.from(form.querySelectorAll('input[name$="[place]"]'))
                    .filter((input) => input !== currentInput)
                    .map((input) => Number.parseInt(input.value ?? '', 10))
                    .filter((value) => Number.isFinite(value))
            );
            const maxPlace = Math.max(1, form.querySelectorAll('select[name$="[status]"]').length);
            for (let candidate = 1; candidate <= maxPlace; candidate += 1) {
                if (!taken.has(candidate)) {
                    return candidate;
                }
            }
            return maxPlace;
        };

        document.querySelectorAll('[data-bracket-athlete]').forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) {
                return;
            }

            button.addEventListener('click', () => {
                const slot = button.closest('[data-race-bracket-slot]');
                if (!slot) {
                    return;
                }

                activeForm = slot.closest('form.execute-heat-form');
                activeSelect = slot.querySelector('select[name$="[status]"]');
                activePlace = slot.querySelector('input[name$="[place]"]');
                activePoints = slot.querySelector('input[name$="[points]"]');
                activeTime = slot.querySelector('input[name$="[time]"]');
                if (!(activeForm instanceof HTMLFormElement) || !(activeSelect instanceof HTMLSelectElement)) {
                    return;
                }

                if (dialogTitle) {
                    dialogTitle.textContent = button.dataset.athleteName ?? button.textContent.trim();
                }

                const metaParts = [button.dataset.heatLabel ?? '', button.dataset.bib ? 'BIB ' + button.dataset.bib : ''].filter(Boolean);
                if (dialogMeta) {
                    dialogMeta.textContent = metaParts.join(' · ');
                }

                const currentLabel = activeSelect.options[activeSelect.selectedIndex]?.textContent?.trim() ?? '';
                const points = Number.parseInt(button.dataset.points ?? '', 10) || 0;
                if (dialogCurrent) {
                    dialogCurrent.textContent = 'Keputusan saat ini: ' + currentLabel
                        + (bracketDialog.dataset.system === 'points' && activeSelect.value === 'finished' && points > 0 ? ' · ' + points + ' poin' : '');
                }

                if (dialogPlace instanceof HTMLInputElement) {
                    dialogPlace.value = activePlace instanceof HTMLInputElement ? activePlace.value : '';
                    dialogPlace.max = button.dataset.heatSize ?? '';
                }
                if (dialogPoints instanceof HTMLInputElement) {
                    dialogPoints.value = activePoints instanceof HTMLInputElement ? activePoints.value : '';
                }
                if (bracketDialog.dataset.timer === '1') {
                    fillDialogTime(activeTime instanceof HTMLInputElement
                        ? storedTimeToMilliseconds(activeTime.value)
                        : null);
                }
                if (dialogTimeField) {
                    dialogTimeField.hidden = bracketDialog.dataset.timer !== '1';
                }
                if (dialogError) {
                    dialogError.textContent = '';
                    dialogError.hidden = true;
                }

                openDialog();
            });
        });

        bracketDialog.querySelectorAll('[data-bracket-execute-status]').forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) {
                return;
            }

            button.addEventListener('click', () => {
                if (!(activeForm instanceof HTMLFormElement) || !(activeSelect instanceof HTMLSelectElement)) {
                    return;
                }

                const status = button.dataset.bracketExecuteStatus ?? 'pending';
                activeSelect.value = status;

                if (status !== 'finished') {
                    if (activePlace instanceof HTMLInputElement) {
                        activePlace.value = '';
                    }
                    if (activePoints instanceof HTMLInputElement) {
                        activePoints.value = '';
                    }
                    if (activeTime instanceof HTMLInputElement) {
                        activeTime.value = '';
                    }
                } else if (bracketDialog.dataset.timer === '1') {
                    const time = readDialogTime();
                    if (time.error) {
                        if (dialogError) {
                            dialogError.textContent = time.error;
                            dialogError.hidden = false;
                        }
                        const focusInput = dialogTimeInputs[time.focus ?? 0];
                        if (focusInput instanceof HTMLInputElement) {
                            focusInput.focus();
                        }

                        return;
                    }
                    if (activeTime instanceof HTMLInputElement) {
                        activeTime.value = time.value;
                    }
                    if (activePoints instanceof HTMLInputElement) {
                        activePoints.value = '';
                    }
                    if (activePlace instanceof HTMLInputElement) {
                        activePlace.value = '';
                    }
                } else if (bracketDialog.dataset.system === 'points') {
                    const pointsValue = dialogPoints instanceof HTMLInputElement ? dialogPoints.value.trim() : '';
                    if (pointsValue === '') {
                        if (dialogError) {
                            dialogError.textContent = 'Isi Poin atlet ini terlebih dahulu sebelum menandai finis.';
                            dialogError.hidden = false;
                        }
                        if (dialogPoints instanceof HTMLInputElement) {
                            dialogPoints.focus();
                        }
                        return;
                    }
                    if (activePoints instanceof HTMLInputElement) {
                        activePoints.value = pointsValue;
                    }
                    if (activePlace instanceof HTMLInputElement) {
                        activePlace.value = '';
                    }
                } else if (activePlace instanceof HTMLInputElement) {
                    if (activePoints instanceof HTMLInputElement) {
                        activePoints.value = '';
                    }
                    const placeValue = dialogPlace instanceof HTMLInputElement ? dialogPlace.value.trim() : '';
                    activePlace.value = placeValue || String(freePlaceFor(activeForm, activePlace));
                }

                closeDialog();
                if (typeof activeForm.requestSubmit === 'function') {
                    activeForm.requestSubmit();
                } else {
                    activeForm.submit();
                }
            });
        });

        bracketDialog.addEventListener('click', (event) => {
            if (event.target === bracketDialog) {
                closeDialog();
            }
        });
    })();
</script>

<script>
    // Pengaturan bagan tersimpan otomatis segera setelah diubah: mengganti
    // sistem nilai (gugur/poin/timer), mode babak, orang per heat, atau
    // yang lolos langsung mengirim formulir pengaturannya. Setelah simpan,
    // halaman dimuat ulang sehingga field eksekusi di modal mengikuti
    // sistem yang baru saja dipilih.
    (function () {
        const settingsForm = document.getElementById('bracket-settings-form');
        if (!(settingsForm instanceof HTMLFormElement)) {
            return;
        }

        let saving = false;
        document.addEventListener('change', (event) => {
            const field = event.target;
            if (saving || !(field instanceof Element) || field.form !== settingsForm) {
                return;
            }

            saving = true;
            if (typeof settingsForm.requestSubmit === 'function') {
                settingsForm.requestSubmit();
            } else {
                settingsForm.submit();
            }
        });
    })();
</script>
@endif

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
