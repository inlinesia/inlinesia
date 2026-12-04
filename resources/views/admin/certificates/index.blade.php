@extends('layouts.admin')

@section('title', 'Cetak sertifikat/piagam — Inlinesia')
@section('section', 'Cetak sertifikat/piagam')

@push('styles')
    @vite('resources/css/certificate.css')
@endpush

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

    {{-- Kartu Canva API opsional. Perlu diperbaiki? Edit kartu ini di file halaman sertifikat. --}}
    <section class="submission-card certificate-canva-card" aria-labelledby="canva-sertifikat-heading">
        <header class="submission-heading">
            <div>
                <h2 id="canva-sertifikat-heading">Canva Autofill (opsional)</h2>
                @if (! $canvaConfigured)
                    <p>Fitur API ini untuk Brand Template Autofill dan tidak diperlukan untuk memakai desain Canva sebagai latar. Untuk itu, unggah PNG/JPG pada bagian desain latar di bawah.</p>
                    <p>Integrasi belum dikonfigurasi untuk Canva Autofill. Jika ingin mengaktifkan fitur API ini, admin server perlu mengatur <code>CANVA_CLIENT_ID</code> dan <code>CANVA_CLIENT_SECRET</code>.</p>
                    <p>URL callback untuk didaftarkan: <code>{{ $canvaCallbackUrl }}</code></p>
                @elseif ($canvaConnection)
                    <p>Akun Canva bersama terhubung. Fitur Autofill ini opsional; desain latar yang diunggah tidak memerlukan koneksi API.</p>
                    @if ($canvaConnection->brand_template_id)
                        <p>Template terpilih: <strong>{{ $canvaConnection->brand_template_name }}</strong></p>
                        @if ($canvaConnection->brand_template_dataset)
                            <p>Data field Autofill:
                                @foreach (array_keys($canvaConnection->brand_template_dataset) as $fieldName)
                                    <code>{{ $fieldName }}</code>{{ $loop->last ? '' : ', ' }}
                                @endforeach
                            </p>
                        @endif
                    @else
                        <p>Pilih Brand Template yang sudah disiapkan untuk Autofill.</p>
                    @endif
                @else
                    <p>Fitur API ini opsional dan hanya untuk mengambil Brand Template Autofill. Untuk memakai desain Canva sebagai latar, unggah PNG/JPG di bagian desain latar.</p>
                @endif
            </div>
        </header>
        @if ($canvaConfigured)
            <div class="submission-actions">
                @if ($canvaConnection)
                    <a class="account-edit-link" href="{{ route('admin.certificates.canva.templates') }}">Pilih template Canva</a>
                    <a class="account-edit-link" href="{{ route('admin.certificates.canva.connect') }}">Hubungkan ulang akun</a>
                @else
                    <a class="submission-approve" href="{{ route('admin.certificates.canva.connect') }}">Hubungkan Canva</a>
                @endif
            </div>
        @endif
    </section>

    {{-- Kartu pustaka latar Canva. Perlu diperbaiki? Edit kartu ini di file halaman sertifikat. --}}
    <section class="submission-card certificate-background-library" aria-labelledby="certificate-background-heading">
        <header class="submission-heading">
            <div>
                <h2 id="certificate-background-heading">Desain sertifikat dari Canva</h2>
                <p>Unduh desain Canva sebagai PNG atau JPG, lalu simpan di sini agar dapat dipilih saat mencetak. Sisakan ruang untuk nama peserta dan detail yang akan ditambahkan Inlinesia.</p>
            </div>
        </header>

        <form method="POST" action="{{ route('admin.certificates.backgrounds.store') }}" enctype="multipart/form-data" class="certificate-background-upload">
            @csrf
            @if ($event)
                <input type="hidden" name="event_id" value="{{ $event->id }}">
            @endif
            <label>Nama desain
                <input type="text" name="name" maxlength="100" value="{{ old('name') }}" placeholder="Mis. Piagam Juara Biru" required>
            </label>
            <label>Orientasi desain
                <select name="orientation" required>
                    <option value="landscape" @selected(old('orientation', 'landscape') === 'landscape')>A4 mendatar (landscape)</option>
                    <option value="portrait" @selected(old('orientation') === 'portrait')>A4 tegak (portrait)</option>
                </select>
            </label>
            <label>File desain (PNG/JPG)
                <input type="file" name="image" accept=".png,.jpg,.jpeg,image/png,image/jpeg" required>
                <small>Maksimal 10 MB. Simpan desain tanpa nama peserta yang berubah-ubah.</small>
            </label>
            <button type="submit" class="submission-approve">Simpan desain</button>
        </form>

        @if ($certificateBackgrounds->isEmpty())
            <div class="listing-empty-state">
                <h3>Belum ada desain latar</h3>
                <p>Unggah desain Canva pertama Anda di atas. Desain ini tidak membutuhkan field Autofill.</p>
            </div>
        @else
            <div class="certificate-background-library-grid">
                @foreach ($certificateBackgrounds as $background)
                    <article class="certificate-background-library-item">
                        <img src="{{ $background['image_url'] }}" alt="Pratinjau {{ $background['name'] }}" loading="lazy">
                        <div>
                            <strong>{{ $background['name'] }}</strong>
                            <small>{{ $background['orientation'] === 'portrait' ? 'A4 tegak' : 'A4 mendatar' }}</small>
                        </div>
                        <form method="POST" action="{{ route('admin.certificates.backgrounds.destroy', $background['id']) }}">
                            @csrf
                            @method('DELETE')
                            @if ($event)
                                <input type="hidden" name="event_id" value="{{ $event->id }}">
                            @endif
                            <button type="submit" class="account-edit-link">Hapus desain</button>
                        </form>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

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

            <form method="POST" action="{{ route('admin.certificates.print.process') }}" enctype="multipart/form-data" id="form-cetak-sertifikat">
                @csrf
                <input type="hidden" name="event_id" value="{{ $event->id }}">

                <fieldset style="border:1px solid var(--border,#d8d8d8);border-radius:8px;margin:0 0 14px;padding:12px">
                    <legend>Isian sertifikat</legend>
                    <div style="display:grid;gap:12px;max-width:760px">
                        <label>Judul sertifikat
                            <input type="text" name="judul" value="{{ old('judul', 'SERTIFIKAT PARTISIPASI') }}" maxlength="255" style="width:100%" data-preview-title-input>
                            <small>Mis. "SERTIFIKAT PARTISIPASI", "PIAGAM PENGHARGAAN", atau "PIAGAM JUARA". Bisa juga kosongkan untuk pakai default.</small>
                        </label>
                        <div style="display:flex;flex-wrap:wrap;gap:12px">
                            <label>Nomor mulai
                                <input type="number" name="nomor_mulai" value="1" min="0" max="999999" style="width:120px">
                            </label>
                            <label>Ukuran kertas
                                <select name="kertas">
                                    <option value="a4-landscape" @selected(old('kertas', 'a4-landscape') === 'a4-landscape')>A4 landscape (mendatar)</option>
                                    <option value="a4" @selected(old('kertas') === 'a4')>A4 (tegak)</option>
                                </select>
                            </label>
                        </div>
                        <fieldset class="certificate-theme-picker" style="border:0;margin:0;padding:0">
                            <legend>Tema sertifikat bawaan</legend>
                            <small>Gunakan tema ini jika tidak memilih desain latar Canva.</small>
                            <div class="certificate-theme-options">
                                @foreach ($certificateThemes as $theme)
                                    <label class="certificate-theme-option">
                                        <input type="radio" name="tema" value="{{ $theme->value }}" @checked(old('tema', $loop->first ? $theme->value : null) === $theme->value) data-preview-theme>
                                        <span>
                                            <strong>{{ $theme->label() }}</strong>
                                            <small>{{ $theme->description() }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="certificate-background-picker">
                            <legend>Desain latar Canva</legend>
                            <p>Pilih satu desain. Ukuran kertas akan mengikuti orientasi desain.</p>
                            <div class="certificate-background-options">
                                <label class="certificate-background-option certificate-background-option--default">
                                    <input type="radio" name="background_id" value="" @checked(! old('background_id')) data-preview-background-option>
                                    <span class="certificate-background-thumbnail certificate-background-thumbnail--default" aria-hidden="true"></span>
                                    <span><strong>Tanpa latar Canva</strong><small>Gunakan tema bawaan</small></span>
                                </label>
                                @foreach ($certificateBackgrounds as $background)
                                    <label class="certificate-background-option">
                                        <input
                                            type="radio"
                                            name="background_id"
                                            value="{{ $background['id'] }}"
                                            @checked((string) old('background_id') === (string) $background['id'])
                                            data-preview-background-option
                                            data-background-url="{{ $background['image_url'] }}"
                                            data-background-orientation="{{ $background['orientation'] }}"
                                        >
                                        <img src="{{ $background['image_url'] }}" alt="" loading="lazy">
                                        <span><strong>{{ $background['name'] }}</strong><small>{{ $background['orientation'] === 'portrait' ? 'A4 tegak' : 'A4 mendatar' }}</small></span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="certificate-typography-picker">
                            <legend>Font dan ukuran huruf</legend>
                            <div class="certificate-typography-grid">
                                @foreach ([
                                    'judul' => ['label' => 'Judul', 'font' => old('font_judul', 'georgia'), 'size' => old('ukuran_judul', 26)],
                                    'nama' => ['label' => 'Nama peserta', 'font' => old('font_nama', 'georgia'), 'size' => old('ukuran_nama', 24)],
                                    'isi' => ['label' => 'Isi sertifikat', 'font' => old('font_isi', 'georgia'), 'size' => old('ukuran_isi', 12)],
                                ] as $key => $settings)
                                    <div class="certificate-typography-control">
                                        <strong>{{ $settings['label'] }}</strong>
                                        <label for="font-{{ $key }}">Font</label>
                                        <select id="font-{{ $key }}" name="font_{{ $key }}" data-preview-font="{{ $key }}">
                                            @foreach ($certificateFonts as $fontValue => $fontLabel)
                                                <option value="{{ $fontValue }}" @selected($settings['font'] === $fontValue)>{{ $fontLabel }}</option>
                                            @endforeach
                                        </select>
                                        <label for="ukuran-{{ $key }}">Ukuran (pt)</label>
                                        <input id="ukuran-{{ $key }}" type="number" name="ukuran_{{ $key }}" min="8" max="48" value="{{ $settings['size'] }}" data-preview-size="{{ $key }}">
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="certificate-upload-picker">
                            <legend>Tanda tangan dan stempel</legend>
                            <div class="certificate-upload-grid">
                                <label>Tanda tangan (PNG)
                                    <input type="file" name="tanda_tangan" accept=".png,image/png" data-preview-image="signature">
                                    <small>Opsional, maksimal 2 MB. Dipakai untuk batch cetak ini saja.</small>
                                </label>
                                <label>Stempel (PNG)
                                    <input type="file" name="stempel" accept=".png,image/png" data-preview-image="stamp">
                                    <small>Opsional, maksimal 2 MB. Dipakai untuk batch cetak ini saja.</small>
                                </label>
                            </div>
                        </fieldset>

                        <section class="certificate-preview-panel" aria-labelledby="preview-sertifikat-heading">
                            <h3 id="preview-sertifikat-heading">Preview sertifikat</h3>
                            <p>Preview mengikuti desain latar atau tema bawaan, font, ukuran huruf, tanda tangan, dan stempel.</p>
                            <div class="certificate-preview-stage" id="certificate-preview-stage">
                                <article class="certificate certificate--klasik" id="certificate-preview" aria-label="Contoh tampilan sertifikat">
                                    <img class="certificate-background-image" alt="" data-preview-background hidden>
                                    <span class="certificate-number">No. 001</span>
                                    <div class="certificate-org">Inlinesia</div>
                                    <h2 class="certificate-title certificate-font--georgia" data-preview-typography="judul">SERTIFIKAT PARTISIPASI</h2>
                                    <p class="certificate-lead certificate-font--georgia" data-preview-typography="isi">Dengan ini disertifikatkan bahwa</p>
                                    <div class="certificate-name certificate-font--georgia" data-preview-typography="nama">Nama Atlet</div>
                                    <p class="certificate-sub certificate-font--georgia" data-preview-typography="isi">Kategori (KU): <strong>Junior Putra</strong> · Klub: <strong>Klub Inline</strong></p>
                                    <p class="certificate-event certificate-font--georgia" data-preview-typography="isi">{{ $event->name }}</p>
                                    <p class="certificate-meta certificate-font--georgia" data-preview-typography="isi">{{ $event->start_date?->format('d/m/Y') }} · {{ $event->venue }}</p>
                                    <div class="certificate-footer">
                                        <div class="certificate-signature">
                                            <div class="certificate-signature-assets" data-preview-assets hidden>
                                                <img class="certificate-signature-image" alt="" data-preview-signature hidden>
                                                <img class="certificate-stamp-image" alt="" data-preview-stamp hidden>
                                            </div>
                                            <div class="line certificate-font--georgia" data-preview-typography="isi">
                                                <strong data-preview-signer>Nama penandatangan</strong><br>
                                                <span data-preview-job>Jabatan</span>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </div>
                            <p id="certificate-preview-error" role="status" hidden></p>
                        </section>

                        <div style="display:flex;flex-wrap:wrap;gap:12px">
                            <label style="flex:1;min-width:180px">Nama penandatangan
                                <input type="text" name="penandatangan_nama" maxlength="255" placeholder="Nama" style="width:100%" data-preview-signer-input>
                            </label>
                            <label style="flex:1;min-width:180px">Jabatan penandatangan
                                <input type="text" name="penandatangan_jabatan" maxlength="255" placeholder="Mis. Ketua Pelaksana" style="width:100%" data-preview-job-input>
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
    (function () {
        var form = document.getElementById('form-cetak-sertifikat');
        var preview = document.getElementById('certificate-preview');
        var previewStage = document.getElementById('certificate-preview-stage');
        var previewBackground = preview ? preview.querySelector('[data-preview-background]') : null;
        var paperSize = form ? form.querySelector('[name="kertas"]') : null;

        document.querySelectorAll('[data-pilih-semua]').forEach(function (button) {
            button.addEventListener('click', function () {
                var checked = button.getAttribute('data-pilih-semua') === '1';
                document.querySelectorAll('#form-cetak-sertifikat input[name="peserta[]"]').forEach(function (box) {
                    box.checked = checked;
                });
            });
        });

        if (!form || !preview || !previewStage) {
            return;
        }

        var themeClasses = ['certificate--klasik', 'certificate--emas', 'certificate--modern'];
        var fontClasses = ['certificate-font--georgia', 'certificate-font--arial', 'certificate-font--times', 'certificate-font--verdana'];

        function updatePreviewTheme() {
            var selectedBackground = form.querySelector('[data-preview-background-option]:checked');
            var backgroundUrl = selectedBackground ? selectedBackground.getAttribute('data-background-url') : '';

            preview.classList.remove.apply(preview.classList, themeClasses);

            if (backgroundUrl) {
                preview.classList.add('certificate--with-background');
                return;
            }

            preview.classList.remove('certificate--with-background');
            var selectedTheme = form.querySelector('[data-preview-theme]:checked');
            if (selectedTheme) {
                preview.classList.add('certificate--' + selectedTheme.value);
            }
        }

        form.querySelectorAll('[data-preview-theme]').forEach(function (input) {
            input.addEventListener('change', updatePreviewTheme);
        });
        function updatePreviewPaperSize() {
            var selectedBackground = form.querySelector('[data-preview-background-option]:checked');
            var backgroundUrl = selectedBackground ? selectedBackground.getAttribute('data-background-url') : '';

            if (backgroundUrl) {
                paperSize.value = selectedBackground.getAttribute('data-background-orientation') === 'portrait'
                    ? 'a4'
                    : 'a4-landscape';
                paperSize.disabled = true;
            } else {
                paperSize.disabled = false;
            }

            previewStage.classList.toggle('is-portrait', paperSize.value === 'a4');
        }

        function updatePreviewBackground() {
            var selectedBackground = form.querySelector('[data-preview-background-option]:checked');
            var backgroundUrl = selectedBackground ? selectedBackground.getAttribute('data-background-url') : '';

            if (backgroundUrl) {
                previewBackground.src = backgroundUrl;
                previewBackground.hidden = false;
            } else {
                previewBackground.removeAttribute('src');
                previewBackground.hidden = true;
            }

            updatePreviewTheme();
            updatePreviewPaperSize();
        }

        form.querySelectorAll('[data-preview-background-option]').forEach(function (input) {
            input.addEventListener('change', updatePreviewBackground);
        });

        form.querySelectorAll('[data-preview-font]').forEach(function (input) {
            function updatePreviewFont() {
                var selector = '[data-preview-typography="' + input.getAttribute('data-preview-font') + '"]';
                preview.querySelectorAll(selector).forEach(function (element) {
                    element.classList.remove.apply(element.classList, fontClasses);
                    element.classList.add('certificate-font--' + input.value);
                });
            }

            input.addEventListener('change', updatePreviewFont);
            updatePreviewFont();
        });

        form.querySelectorAll('[data-preview-size]').forEach(function (input) {
            function updatePreviewSize() {
                var selector = '[data-preview-typography="' + input.getAttribute('data-preview-size') + '"]';
                preview.querySelectorAll(selector).forEach(function (element) {
                    if (input.value !== '') {
                        element.style.fontSize = input.value + 'pt';
                    }
                });
            }

            input.addEventListener('input', updatePreviewSize);
            updatePreviewSize();
        });

        var titleInput = form.querySelector('[data-preview-title-input]');
        function updatePreviewTitle() {
            preview.querySelector('[data-preview-typography="judul"]').textContent = titleInput.value || 'SERTIFIKAT PARTISIPASI';
        }
        titleInput.addEventListener('input', updatePreviewTitle);
        updatePreviewTitle();

        var signerInput = form.querySelector('[data-preview-signer-input]');
        function updatePreviewSigner() {
            preview.querySelector('[data-preview-signer]').textContent = signerInput.value || 'Nama penandatangan';
        }
        signerInput.addEventListener('input', updatePreviewSigner);
        updatePreviewSigner();

        var jobInput = form.querySelector('[data-preview-job-input]');
        function updatePreviewJob() {
            preview.querySelector('[data-preview-job]').textContent = jobInput.value || 'Jabatan';
        }
        jobInput.addEventListener('input', updatePreviewJob);
        updatePreviewJob();

        form.querySelectorAll('[data-preview-image]').forEach(function (input) {
            input.addEventListener('change', function () {
                var image = preview.querySelector('[data-preview-' + input.getAttribute('data-preview-image') + ']');
                var assets = preview.querySelector('[data-preview-assets]');
                var error = document.getElementById('certificate-preview-error');
                var file = input.files[0];

                error.hidden = true;
                if (!file) {
                    image.removeAttribute('src');
                    image.hidden = true;
                    assets.hidden = !assets.querySelector('img[src]');
                    return;
                }

                var reader = new FileReader();
                reader.onload = function () {
                    if (input.files[0] !== file) {
                        return;
                    }

                    if (typeof reader.result === 'string') {
                        image.src = reader.result;
                        image.hidden = false;
                        assets.hidden = false;
                    }
                };
                reader.onerror = function () {
                    error.textContent = 'File tidak dapat dimuat untuk preview.';
                    error.hidden = false;
                };
                reader.readAsDataURL(file);
            });
        });

        paperSize.addEventListener('change', updatePreviewPaperSize);
        updatePreviewBackground();
    })();
</script>
@endsection
