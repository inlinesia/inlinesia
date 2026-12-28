# ADR 0151: Halaman Bagan Turnamen React

## Status
Diterima.

## Konteks
Setelah halaman hari lomba React (ADR 0150), rencana kerja React Inlinesia memuat halaman terakhir pengelolaan event: **bagan turnamen** (`/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan`, `owner.events.race.bracket`). Versi Blade berukuran 1826 baris (termasuk CSS tema sendiri dan skrip dialog eksekusi heat: pengaturan mode per babak, rilis bagan, eksekusi hasil per heat, penyisihan otomatis). Data bagan (kolom tahap berisi heat & slot atlet, podium juara, proyeksi peserta) disusun di `EventRaceBracketController`. Otorisasi: pengelola selalu boleh; peserta/klub hanya boleh setelah bagan dirilis (`isBracketReleased()`).

## Keputusan
- Menambahkan route `react.owner.events.race.bracket` (`GET /react/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan`) di grup middleware `['auth', 'event-access']`.
- Memisahkan logika data `show()` ke method private `bracketData()` yang dipakai bersama oleh `show()` (Blade) dan `reactShow()` (React), termasuk logika penyusunan penyisihan otomatis dan pengecekan `canManage`/rilis.
- Halaman `resources/react/pages/EventRaceBracketPage.jsx` **hanya tampilan baca** (tanpa pengaturan babak, tanpa rilis, tanpa eksekusi heat): tab KU & mata lomba, ringkasan pengaturan babak, kolom tahap (penyisihan, perempat final, semifinal, final) berisi heat dan slot atlet (BIB, nama, urutan, waktu, lolos), serta podium juara. Tombol **"Buka tampilan lengkap (Blade)"** mengarah ke halaman Blade untuk aksi.
- Menambahkan view wrapper `resources/views/react/event-race-bracket.blade.php` dan loader `event-race-bracket` di `resources/react/app.jsx`.
- Menambahkan tautan "Buka versi React" di header bagan Blade lama (tautan mempertahankan parameter `kategori`, `mata_lomba`, `gender`).
- Menambahkan test di `tests/Feature/ReactRaceBracketTest.php`: pemilik membuka bagan + props kolom/heat/pengaturan/podium, peserta ditolak sebelum rilis dan boleh sesudah rilis, dan 404 bila belum ada kategori.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback dan satu-satunya tempat untuk pengaturan mode babak, rilis bagan, dan eksekusi hasil heat (termasuk dialog & AJAX).
- Otorisasi (`canManage`, `isBracketReleased()`), proyeksi peserta, penyusunan penyisihan otomatis, dan perhitungan podium tidak berubah.
- Sisa endpoint kecil `events.registrations.*` dan halaman admin belum dikonversi.
