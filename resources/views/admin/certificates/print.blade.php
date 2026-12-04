@extends('layouts.certificate')

@section('title', $judul.' — '.$event->name)

@php($kertasLandscape = $kertas === 'a4-landscape')

@push('styles')
    <style>
        @page { size: A4 {{ $kertasLandscape ? 'landscape' : 'portrait' }}; margin: {{ $certificateBackground ? '0' : '10mm' }}; }
    </style>
@endpush

@section('content')
{{-- Halaman cetak sertifikat/piagam (khusus admin). Satu sertifikat per halaman kertas.
     Perlu diperbaiki? Edit file ini: resources/views/admin/certificates/print.blade.php
     (styling di resources/css/certificate.css). Data dari app/Http/Controllers/Admin/CertificateController.php@print. --}}
<div class="certificate-toolbar no-print">
    <div>
        <strong>{{ $registrations->count() }} sertifikat</strong>
        <span class="certificate-hint">· {{ $event->name }} · {{ $kertasLandscape ? 'A4 landscape' : 'A4 tegak' }}</span>
    </div>
    <div style="display:flex;gap:10px;align-items:center">
        <a href="{{ route('admin.certificates.index', ['event_id' => $event->id]) }}">Kembali pilih peserta</a>
        <button type="button" class="certificate-print-button" data-print-page>Cetak / Simpan PDF</button>
    </div>
</div>

@if ($registrations->isEmpty())
    <div class="no-print" style="padding:24px;font-family:system-ui,sans-serif">
        <p>Tidak ada peserta terpilih yang layak dicetak.</p>
        <a class="certificate-empty-link" href="{{ route('admin.certificates.index', ['event_id' => $event->id]) }}">Kembali pilih peserta</a>
    </div>
@endif

<main class="certificate-sheets {{ $kertasLandscape ? '' : 'kertas-a4-portrait' }}" @if (! $kertasLandscape) data-kertas="a4" @endif>
    @foreach ($registrations as $registration)
        {{-- Kartu sertifikat satu peserta. Perlu diperbaiki? Edit kartu ini di bagian @foreach di file ini. --}}
        <section class="certificate {{ $certificateBackground ? 'certificate--with-background' : 'certificate--'.$certificateTheme->value }}" aria-label="Sertifikat {{ $registration->participant_name }}">
            @if ($certificateBackgroundUrl)
                <img class="certificate-background-image" src="{{ $certificateBackgroundUrl }}" alt="">
            @endif
            <span class="certificate-number">No. {{ str_pad((string) ($nomorMulai + $loop->index), 3, '0', STR_PAD_LEFT) }}</span>

            <div class="certificate-org">Inlinesia</div>
            <h1 class="certificate-title certificate-font--{{ $certificateTypography['title']['font'] }}" style="font-size: {{ $certificateTypography['title']['size'] }}pt">{{ $judul }}</h1>

            <p class="certificate-lead certificate-font--{{ $certificateTypography['body']['font'] }}" style="font-size: {{ $certificateTypography['body']['size'] }}pt">Dengan ini disertifikatkan bahwa</p>
            <div class="certificate-name certificate-font--{{ $certificateTypography['name']['font'] }}" style="font-size: {{ $certificateTypography['name']['size'] }}pt">{{ $registration->participant_name }}</div>

            <p class="certificate-sub certificate-font--{{ $certificateTypography['body']['font'] }}" style="font-size: {{ $certificateTypography['body']['size'] }}pt">
                @if ($registration->category)Kategori (KU): <strong>{{ $registration->category }}</strong>@endif
                @if ($registration->category && $registration->club_name) · @endif
                @if ($registration->club_name)Klub: <strong>{{ $registration->club_name }}</strong>@elseif (! $registration->club_name)Klub: <strong>Mandiri</strong>@endif
            </p>

            <p class="certificate-event certificate-font--{{ $certificateTypography['body']['font'] }}" style="font-size: {{ $certificateTypography['body']['size'] }}pt">{{ $event->name }}</p>
            <p class="certificate-meta certificate-font--{{ $certificateTypography['body']['font'] }}" style="font-size: {{ $certificateTypography['body']['size'] }}pt">
                {{ $event->start_date?->format('d/m/Y') }}
                @if ($event->end_date && $event->end_date->ne($event->start_date))–{{ $event->end_date->format('d/m/Y') }}@endif
                @if ($event->venue) · {{ $event->venue }}@endif
            </p>

            <div class="certificate-footer">
                <div class="certificate-signature" style="width:100%;text-align:center">
                    @if ($signatureImage || $stampImage)
                        <div class="certificate-signature-assets">
                            @if ($stampImage)
                                <img class="certificate-stamp-image" src="{{ $stampImage }}" alt="">
                            @endif
                            @if ($signatureImage)
                                <img class="certificate-signature-image" src="{{ $signatureImage }}" alt="">
                            @endif
                        </div>
                    @endif
                    @if ($penandatanganNama || $penandatanganJabatan)
                        <div class="line certificate-font--{{ $certificateTypography['body']['font'] }}" style="font-size: {{ $certificateTypography['body']['size'] }}pt">
                            @if ($penandatanganNama)<strong>{{ $penandatanganNama }}</strong><br>@endif
                            @if ($penandatanganJabatan){{ $penandatanganJabatan }}@endif
                        </div>
                    @else
                        <div class="line certificate-font--{{ $certificateTypography['body']['font'] }}" style="font-size: {{ $certificateTypography['body']['size'] }}pt"><span style="color:#6b7280">Penandatangan</span></div>
                    @endif
                </div>
            </div>
        </section>
    @endforeach
</main>
@endsection
