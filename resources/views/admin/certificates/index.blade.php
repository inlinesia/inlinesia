@extends('layouts.admin')

@section('title', 'Cetak sertifikat/piagam — Inlinesia')
@section('section', 'Cetak sertifikat/piagam')

@section('content')
{{-- Halaman khusus admin: pilih event + peserta, lalu buka halaman cetak.
     Perlu diperbaiki? Edit file ini: resources/views/admin/certificates/index.blade.php
     (logika data di app/Http/Controllers/Admin/CertificateController.php@index). --}}
<div class="page-content account-admin-page">
    <section class="welcome-row">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> ADMIN</div>
            <h1>Cetak sertifikat/piagam</h1>
            <p class="page-subtitle">Pilih event dan peserta, lalu cetak satu sertifikat per halaman. Bisa disimpan sebagai PDF lewat dialog cetak browser.</p>
        </div>
        <a class="form-back-link" href="{{ route('admin.dashboard') }}">Kembali ke panel</a>
    </section>

    @if ($errors->any())
        <div class="admin-flash" role="alert" style="border-color:#b91c1c;color:#b91c1c">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Kartu 1: pilih event + filter.
         Perlu diperbaiki? Edit kartu ini di resources/views/admin/certificates/index.blade.php (bagian "Pilih event"). --}}
    <section class="submission-card" aria-labelledby="pilih-event">
        <header class="submission-heading"><h2 id="pilih-event">1. Pilih event &amp; filter</h2></header>
        <form method="GET" action="{{ route('admin.certificates.index') }}" class="certificate-filter-form" style="display:grid;gap:12px;max-width:640px">
            <label>Event
                <select name="event_id" style="width:100%">
                    <option value="">— Pilih event —</option>
                    @foreach ($events as $eventOption)
                        <option value="{{ $eventOption->id }}" @selected($event?->id === $eventOption->id)>
                            {{ $eventOption->name }} · {{ $eventOption->start_date?->format('d/m/Y') }}
                        </option>
                    @endforeach
                </select>
            </label>
            <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:end">
                <label style="flex:1;min-width:180px">Kategori (KU)
                    <select name="kategori" style="width:100%">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected($kategori === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="display:flex;gap:6px;align-items:center;padding-bottom:6px">
                    <input type="checkbox" name="hanya_lunas" value="1" @checked($hanyaLunas)> Hanya peserta lunas
                </label>
            </div>
            <div><button class="submission-approve" type="submit">Tampilkan peserta</button></div>
        </form>
    </section>

    @if ($event)
        {{-- Kartu 2: pilih peserta + isian sertifikat.
             Perlu diperbaiki? Edit kartu ini di resources/views/admin/certificates/index.blade.php (bagian "Pilih peserta"). --}}
        <section class="submission-card" aria-labelledby="pilih-peserta" style="margin-top:16px">
            <header class="submission-heading">
                <div>
                    <span class="account-eyebrow">{{ $event->name }}</span>
                    <h2 id="pilih-peserta">2. Pilih peserta &amp; isian sertifikat</h2>
                    <p>{{ $event->start_date?->format('d/m/Y') }} · {{ $event->venue }} · {{ $registrations->count() }} peserta ditampilkan</p>
                </div>
            </header>

            <form method="GET" action="{{ route('admin.certificates.print') }}" id="form-cetak-sertifikat">
                <input type="hidden" name="event_id" value="{{ $event->id }}">

                <fieldset style="border:1px solid var(--border,#d8d8d8);border-radius:8px;margin:0 0 14px;padding:12px">
                    <legend>Isian sertifikat</legend>
                    <div style="display:grid;gap:12px;max-width:640px">
                        <label>Judul sertifikat
                            <input type="text" name="judul" value="SERTIFIKAT PARTISIPASI" maxlength="255" style="width:100%">
                            <small>Mis. "SERTIFIKAT PARTISIPASI", "PIAGAM PENGHARGAAN", atau "PIAGAM JUARA". Bisa juga kosongkan untuk pakai default.</small>
                        </label>
                        <div style="display:flex;flex-wrap:wrap;gap:12px">
                            <label>Nomor mulai
                                <input type="number" name="nomor_mulai" value="1" min="0" max="999999" style="width:120px">
                            </label>
                            <label>Ukuran kertas
                                <select name="kertas">
                                    <option value="a4-landscape">A4 landscape (mendatar)</option>
                                    <option value="a4">A4 (tegak)</option>
                                </select>
                            </label>
                        </div>
                        <fieldset class="certificate-theme-picker" style="border:0;margin:0;padding:0">
                            <legend>Tema sertifikat</legend>
                            <div class="certificate-theme-options">
                                @foreach ($certificateThemes as $theme)
                                    <label class="certificate-theme-option">
                                        <input type="radio" name="tema" value="{{ $theme->value }}" @checked($loop->first)>
                                        <span class="certificate-theme-preview certificate-theme-preview--{{ $theme->value }}" aria-hidden="true">
                                            <span class="certificate-theme-preview-org">INLINESIA</span>
                                            <span class="certificate-theme-preview-title">SERTIFIKAT</span>
                                            <span class="certificate-theme-preview-line"></span>
                                            <span class="certificate-theme-preview-name">Nama Atlet</span>
                                            <span class="certificate-theme-preview-meta">Kategori · Klub</span>
                                            <span class="certificate-theme-preview-sign"></span>
                                        </span>
                                        <span>
                                            <strong>{{ $theme->label() }}</strong>
                                            <small>{{ $theme->description() }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div style="display:flex;flex-wrap:wrap;gap:12px">
                            <label style="flex:1;min-width:180px">Nama penandatangan
                                <input type="text" name="penandatangan_nama" maxlength="255" placeholder="Nama" style="width:100%">
                            </label>
                            <label style="flex:1;min-width:180px">Jabatan penandatangan
                                <input type="text" name="penandatangan_jabatan" maxlength="255" placeholder="Mis. Ketua Pelaksana" style="width:100%">
                            </label>
                        </div>
                    </div>
                </fieldset>

                <div class="submission-actions" style="margin-bottom:10px">
                    <button class="account-edit-link" type="button" data-pilih-semua="1">Pilih semua</button>
                    <button class="account-edit-link" type="button" data-pilih-semua="0">Kosongkan</button>
                </div>

                @if ($registrations->isEmpty())
                    <div class="listing-empty-state"><h3>Tidak ada peserta yang cocok</h3><p>Peserta disetujui akan muncul di sini. Coba ubah filter kategori atau matikan "Hanya peserta lunas".</p></div>
                @else
                    <div class="account-table-card" style="overflow:auto">
                        <table class="account-table event-roster-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th scope="col" style="width:36px"><span class="visually-hidden">Pilih</span></th>
                                    <th scope="col">Nama peserta</th>
                                    <th scope="col">Kategori (KU)</th>
                                    <th scope="col">Klub</th>
                                    <th scope="col">BIB</th>
                                    <th scope="col">Status bayar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($registrations as $registration)
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="peserta[]" value="{{ $registration->id }}" checked
                                                   aria-label="Pilih {{ $registration->participant_name }}">
                                        </td>
                                        <th scope="row">{{ $registration->participant_name }}</th>
                                        <td>{{ $registration->category ?: '—' }}</td>
                                        <td>{{ $registration->club_name ?: 'Mandiri' }}</td>
                                        <td>{{ $registration->bib_number ?: '—' }}</td>
                                        <td>
                                            {{ match ($registration->payment_status) {
                                                'paid' => 'Terbayar',
                                                'pending' => 'Menunggu konfirmasi',
                                                default => 'Belum bayar',
                                            } }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="submission-actions" style="margin-top:14px">
                        <button class="submission-approve" type="submit">Cetak sertifikat terpilih</button>
                    </div>
                @endif
            </form>
        </section>
    @endif
</div>

<script>
    // Pilih semua / kosongkan centang peserta (skrip kecil halaman ini saja).
    document.querySelectorAll('[data-pilih-semua]').forEach(function (button) {
        button.addEventListener('click', function () {
            var checked = button.getAttribute('data-pilih-semua') === '1';
            document.querySelectorAll('#form-cetak-sertifikat input[name="peserta[]"]').forEach(function (box) {
                box.checked = checked;
            });
        });
    });
</script>
@endsection
