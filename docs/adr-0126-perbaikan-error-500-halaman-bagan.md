# ADR 0126: Perbaikan Error 500 pada Halaman Bagan Turnamen

## Status
Diterima.

## Konteks
Halaman bagan turnamen menghasilkan HTTP 500. Dua penyebab tercatat di
`storage/logs/laravel.log`:

- `ParseError: syntax error, unexpected token "@"` pada compiled view
  `bracket.blade.php` (14 Desember 2026). File Blade yang tersimpan sudah valid;
  yang bermasalah adalah compiled view lama yang tersimpan di
  `storage/framework/views`.
- `SQLSTATE[HY000]: no such column: bracket_config` saat pengaturan bagan
  disimpan (15 Desember 2026). Dua migrasi
  (`2026_12_08_115701_add_bracket_released_at...` dan
  `2026_12_08_142652_add_bracket_config...`) masih berstatus Pending pada database
  lokal, sehingga kolom yang dibaca/ditulis `EventRaceBracketController` belum ada.

## Keputusan
- Membersihkan compiled view (`php artisan view:clear`) lalu menyusun ulang cache
  (`php artisan view:cache`) agar Blade dikompilasi ulang dari sumber terbaru.
- Menjalankan kedua migrasi yang Pending (`php artisan migrate --force`) sehingga
  kolom `bracket_released_at` dan `bracket_config` tersedia di database lokal.
- Tidak mengubah logika controller maupun skema migrasi: kode dan migrasi sudah
  benar, yang tertinggal hanya kondisi database lokal dan compiled view.
- Tidak menyentuh file lain di luar kebutuhan perbaikan ini.

## Konsekuensi
- Halaman bagan turnamen kembali merender normal; verifikasi dilakukan pada 141
  kombinasi event × kategori × mata lomba × gender, semuanya berhasil (0 gagal).
- Simpan pengaturan bagan tidak lagi menghasilkan error SQL; kolom
  `bracket_config` dan `bracket_released_at` sudah diverifikasi ada.
- Tes `tests/Feature/EventRaceFormatTest.php` lolos (63 tes, 462 assertion).
- Perubahan ini bersifat lokal pada database dan cache; tidak ada perubahan kode
  aplikasi yang perlu di-rollback.
