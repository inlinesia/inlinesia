# ADR 0150: Halaman Hari Lomba React

## Status
Diterima.

## Konteks
Setelah form ajukan/ubah event React (ADR 0149), rencana kerja React Inlinesia memuat halaman pengelolaan event berikutnya: **hari lomba** (`/dasbor-peserta/kejuaraan/{event}/perlombaan/hari`, `owner.events.race.day`), versi Blade 255 baris + partial heat 175 baris. Halaman ini menampilkan tab KU & mata lomba, ringkasan format (peserta per babak, per grup, lolos, penilaian, tahapan, lawan, juara), grup/babak, form hasil per babak (status Menang/Tidak muncul/DNF/DSQ/Ulangi/Tunda + urutan, waktu, catatan), tombol siapkan grup, tombol susun tahap (`advance`), dan papan hasil (`standings`). Semua aksi memakai form POST/PATCH biasa dengan CSRF.

## Keputusan
- Menambahkan route `react.owner.events.race.day` (`GET /react/dasbor-peserta/kejuaraan/{event}/perlombaan/hari`) di grup middleware `['auth', 'event-access']`.
- Memisahkan logika data `show()` ke method private `dayData()` yang dipakai bersama oleh `show()` (Blade) dan `reactShow()` (React).
- `reactShow()` mengirim props JSON: event, `categories`, `races`, `category`, `race`, `entrants`, `released`, `format` (ringkasan aturan terpilih), `stageMeta`, `groups` (label, stage, status, siap/sedang berjalan, departemen `prepareUrl`, heats/entries dengan `updateUrl`/`postponeUrl` dan status juara/lolos), `standings`, `entryStatuses` (daftar status hasil), `raceOrderUrl`, `bracketUrl`, `dayUrl`, `advanceUrl`, `warnings`, `validationErrors`, `statusMessage`, `routes`, `csrfToken`, dll.
- Halaman `resources/react/pages/EventRaceDayPage.jsx` merender tampilan setara Blade: tab kategori/mata lomba (link ke `owner.events.race.day`), ringkasan format, grup + babak, form hasil babak dengan tombol cepat (status + urutan), tombol `Siapkan peserta`, tombol `Susun <tahap>`, dan papan hasil.
- Semua form (siapkan grup, simpan hasil babak, tunda atlet, susun tahap) memakai endpoint Laravel yang sama sehingga validasi, perhitungan poin/lolos, dan status babak tetap di `EventRaceDayController`/`RaceHeatBuilder`/`RaceStandings`.
- Menambahkan view wrapper `resources/views/react/event-race-day.blade.php`, loader `event-race-day` di `resources/react/app.jsx`, dan tautan "Buka versi React" di halaman Blade lama.
- Menambahkan test di `tests/Feature/ReactRaceDayTest.php`: render grup/babak/entries, heats menjadi editable setelah grup disiapkan, dan 403 untuk non-pemilik.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback.
- Konfirmasi `data-confirm` pada tombol tertentu (tunda, susun tahap) hanya ada di versi Blade.
- Perhitungan poin, kelolosan, papan hasil, dan otorisasi `authorizeManager()` tidak berubah.
- Halaman bagan turnamen (`owner.events.race.bracket`, 1826 baris, banyak AJAX) dan sisa endpoint kecil `events.registrations.*` serta halaman admin belum dikonversi.
