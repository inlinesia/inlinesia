# ADR 0127: Hapus Variabel $showsPodium dari Tampilan Bagan Turnamen

## Status
Diterima.

## Konteks
Setelah perbaikan ADR 0126 ter-deploy, halaman bagan turnamen di produksi masih
menghasilkan HTTP 500. Log produksi (`/home/kilatsch/inlinesia-app/storage/logs/laravel.log`)
menunjukkan: `ErrorException: Undefined variable $showsPodium` pada compiled view
`bracket.blade.php`.

`EventRaceBracketController::show()` tidak lagi mengirim variabel `$showsPodium`
ke view. Podium adalah keputusan akhir, bukan babak, sehingga statusnya tidak
dipakai lagi. Namun versi `bracket.blade.php` yang ter-commit masih memakai
variabel tersebut di dua tempat (kelas `is-skipped` dan `@if ($showsPodium)`).
Perbaikan sudah ada di working tree tetapi belum di-commit, sehingga deploy
memakai versi lama.

## Keputusan
- Meng-commit perubahan `resources/views/verified/events/race/bracket.blade.php`
  yang menghapus dua referensi `$showsPodium`.
- Kolom podium selalu dirender sebagai hasil akhir; tidak ada lagi status
  "terlewat" yang dikendalikan variabel tersebut.
- Tidak mengubah controller: ia memang tidak menyediakan `$showsPodium`.
- Cache Blade dibersihkan setelah perubahan agar compiled view lama tidak
  dipakai ulang.

## Konsekuensi
- RED terverifikasi: dengan file versi lama, tes
  `test_the_bracket_shows_visible_execution_controls_per_athlete_in_the_actual_heat`
  gagal dengan 500 / `Undefined variable $showsPodium`.
- GREEN terverifikasi: setelah perubahan dan `view:clear`, seluruh
  `EventRaceFormatTest.php` lolos (63 tes, 462 assertion).
- Halaman bagan produksi tidak lagi bergantung pada variabel yang tidak ada.
- Compile cache harus tetap dibersihkan saat deploy; hook deploy sudah
  melakukan `view:clear` + `view:cache`.
