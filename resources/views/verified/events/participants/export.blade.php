@extends('layouts.public')

@section('title', 'Seluruh daftar peserta — '.$event->name)
@section('description', 'Daftar lengkap peserta kejuaraan '.$event->name.', siap disimpan sebagai PDF.')
@section('body-class', 'auth-page event-roster-export')

@section('content')
{{-- Halaman khusus simpan-PDF. Lebar kertasnya dihitung dari lebar tabel di
     app.js, jadi tidak perlu dirapatkan ke A4 dan tidak ada kolom yang
     terpotong kertas. --}}
<main
    class="profile-page event-registration-management"
    data-export-page
    data-selected-columns="{{ implode(',', $selectedColumns) }}"
    @if ($printNow) data-auto-print="true" @endif
>
    <header class="event-registration-heading">
        <div>
            <span class="account-eyebrow">SIMPAN SEBAGAI PDF</span>
            <h1>{{ $canManage ? 'Seluruh daftar peserta' : 'Daftar peserta' }}</h1>
            <p>
                {{ $event->name }} · {{ $registrations->count() }} atlet ·
                {{ $event->start_date->format('d/m/Y') }}–{{ $event->end_date->format('d/m/Y') }} · {{ $event->venue }}
            </p>
        </div>
        <div class="event-registration-heading-actions no-print">
            <button class="account-edit-link" type="button" data-print-page>Simpan sebagai PDF</button>
            <a class="account-edit-link" href="{{ route('events.registrations.index', $event) }}">Kembali ke daftar</a>
        </div>
    </header>

    <section class="account-table-card event-roster-table-card" aria-label="Seluruh daftar peserta">
        <div class="account-table-heading">
            <span class="account-eyebrow">DAFTAR LENGKAP</span>
            <h2>{{ $registrations->count() }} atlet</h2>
            <p class="no-print">
                Seluruh peserta ikut terbuka di halaman ini, tanpa halaman 1, 2, 3.
                Ukuran kertasnya mengikuti lebar tabel, jadi kolom tidak pernah terpotong.
            </p>
        </div>

        @if ($canManage && $categories !== [])
            {{-- Hanya kategori aktif yang ikut tercetak atau disimpan sebagai PDF. --}}
            <div class="event-roster-category-toggles no-print" role="group" aria-label="KU yang ikut dicetak">
                <span class="event-roster-category-toggles-label">KU dicetak</span>
                <div class="event-roster-category-toggles-list">
                    @foreach ($categories as $category)
                        <button
                            class="event-roster-category-toggle is-active"
                            type="button"
                            aria-pressed="true"
                            data-category-toggle="{{ $category }}"
                        >{{ $category !== '' ? $category : 'Belum memiliki KU' }}</button>
                    @endforeach
                </div>
                <small>Hanya KU aktif yang ikut dicetak atau di-export PDF.</small>
            </div>
        @endif

        <div class="event-roster-table-wrap">
            <table class="event-roster-table">
                <thead>
                    <tr>
                        <th scope="col" data-roster-column="nomor">No.</th>
                        <th scope="col" data-roster-column="bib">BIB</th>
                        <th scope="col" data-roster-column="nama">Nama</th>
                        @if ($canManage)
                            <th scope="col" data-roster-column="panggilan">Nama panggilan</th>
                            <th scope="col" data-roster-column="email">Email</th>
                            <th scope="col" data-roster-column="identitas">NIK / paspor</th>
                            <th scope="col" data-roster-column="lahir">Tanggal lahir</th>
                            <th scope="col" data-roster-column="gender">Gender</th>
                            <th scope="col" data-roster-column="domisili">Asal daerah</th>
                            <th scope="col" data-roster-column="kontak">Kontak</th>
                            <th scope="col" data-roster-column="wali">Wali</th>
                        @endif
                        <th scope="col" data-roster-column="klub">Klub</th>
                        <th scope="col" data-roster-column="kategori">KU (Kelompok Usia)</th>
                        <th scope="col" data-roster-column="mata-lomba">Mata lomba</th>
                        @if ($canManage)
                            <th scope="col" data-roster-column="tahun">Tahun lahir</th>
                            <th scope="col" data-roster-column="pembayaran">Pembayaran</th>
                        @endif
                        <th scope="col" data-roster-column="status">Status</th>
                        @if ($canManage)
                            <th scope="col" data-roster-column="biaya">Biaya</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @php($previousCategory = null)
                    @foreach ($registrations as $registration)
                        @if ($registration->category !== $previousCategory)
                            @php($previousCategory = $registration->category)
                            <tr class="event-roster-group-row" data-category="{{ $registration->category }}">
                                <th scope="colgroup" colspan="{{ $canManage ? 18 : 7 }}">
                                    {{ $registration->category ?: 'Belum memiliki KU' }}
                                    <span class="event-roster-group-meta">
                                        {{ $registrations->where('category', $registration->category)->count() }} peserta
                                    </span>
                                </th>
                            </tr>
                        @endif
                        <tr data-category="{{ $registration->category }}">
                            <td data-label="No." class="event-roster-number" data-roster-column="nomor">{{ $loop->iteration }}</td>
                            <td data-label="BIB" data-roster-column="bib">{{ $registration->bib_number ?: '—' }}</td>
                            {{-- Baris nama hanya memuat nama lengkap; nama
                                 panggilan dan email punya kolomnya sendiri. --}}
                            <th scope="row" data-label="Nama" data-roster-column="nama">
                                <span class="event-roster-name">
                                    <strong>{{ $registration->participant_name }}</strong>
                                </span>
                            </th>
                            @if ($canManage)
                                <td data-label="Nama panggilan" data-roster-column="panggilan">{{ $registration->nickname ?: '—' }}</td>
                                <td data-label="Email" data-roster-column="email">{{ $registration->user->email }}</td>
                                <td data-label="NIK / paspor" class="event-roster-identity" data-roster-column="identitas">
                                    @if ($registration->isForeignNational())
                                        <span class="event-roster-identity-tag">Paspor</span>
                                    @endif
                                    {{ $registration->maskedIdentity() }}
                                    @if ($registration->nationality)
                                        <small>{{ $registration->nationality }}</small>
                                    @endif
                                </td>
                                <td data-label="Tanggal lahir" data-roster-column="lahir">{{ $registration->date_of_birth?->format('d/m/Y') ?: '—' }}</td>
                                <td data-label="Gender" data-roster-column="gender">{{ $registration->gender === 'male' ? 'Laki-laki' : ($registration->gender === 'female' ? 'Perempuan' : '—') }}</td>
                                <td data-label="Asal daerah" data-roster-column="domisili">{{ $registration->address ?: '—' }}</td>
                                <td data-label="Kontak" class="event-roster-contact-cell" data-roster-column="kontak">
                                    @if ($registration->whatsapp)
                                        <a class="event-roster-contact-link" href="https://wa.me/{{ preg_replace('/\D+/', '', preg_replace('/^0/', '62', $registration->whatsapp)) }}" target="_blank" rel="noopener">
                                            {{ $registration->whatsapp }}
                                        </a>
                                    @else
                                        <span class="event-roster-fee-empty">—</span>
                                    @endif
                                </td>
                                <td data-label="Wali" data-roster-column="wali">{{ $registration->guardian_name ?: '—' }}</td>
                            @endif
                            <td data-label="Klub" data-roster-column="klub">{{ $registration->club_name ?: 'Mandiri' }}</td>
                            <td data-label="KU (Kelompok Usia)" data-roster-column="kategori">{{ $registration->category ?: '—' }}</td>
                            <td data-label="Mata lomba" data-roster-column="mata-lomba">{{ implode(', ', $registration->races) }}</td>
                            @if ($canManage)
                                <td data-label="Tahun lahir" data-roster-column="tahun">{{ $registration->birth_year }}</td>
                                <td data-label="Pembayaran" class="event-roster-payment-cell" data-roster-column="pembayaran">
                                    <strong class="event-roster-payment-state {{ $registration->payment_status === 'paid' ? 'is-paid' : 'is-unpaid' }}">
                                        {{ match ($registration->payment_status) {
                                            'pending' => 'Menunggu konfirmasi',
                                            'paid' => $event->is_free ? 'Dikonfirmasi' : 'Terbayar',
                                            default => 'Belum bayar',
                                        } }}
                                    </strong>
                                    @if ($registration->payment_channel)
                                        <small>{{ ucfirst($registration->payment_channel) }}</small>
                                    @endif
                                </td>
                            @endif
                            <td data-label="Status" data-roster-column="status">
                                <span class="guest-registration-status status-{{ $registration->status }}">
                                    {{ match ($registration->status) {
                                        'pending' => 'Menunggu',
                                        'approved' => 'Diterima',
                                        'rejected' => 'Perlu ditinjau',
                                        default => ucfirst($registration->status),
                                    } }}
                                </span>
                            </td>
                            @if ($canManage)
                                <td data-label="Biaya" class="event-roster-fee-cell" data-roster-column="biaya">
                                    {{ $registration->fee_total === null ? '—' : \App\Services\CategoryFeeCalculator::rupiah($registration->fee_total) }}
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</main>
@endsection
