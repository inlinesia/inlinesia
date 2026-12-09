# ADR 0108: Cegah Cache Kosong Menyembunyikan Tombol Bagan

## Status
Diterima.

## Konteks
Peserta non-pemilik event sudah bisa membuka halaman bagan yang dirilis, tetapi tautan **Lihat Bagan Turnamen** di kartu pembagian KU belum selalu muncul. ADR 0107 menambahkan branch rendering, namun `Event::releasedBracketFor()` membaca `$this->raceSettings`. Bila relasi Eloquent sudah ter-cache kosong pada model sebelum `bracket_released_at` ditambahkan atau diubah, `first()` membaca koleksi lama dan mengembalikan `null`, meski database sudah memuat setting rilis.

Saya menambahkan test reproduksi yang mem-cache `$event->raceSettings` kosong, membuat `EventCategoryRaceSetting` dengan `bracket_released_at`, lalu memanggil `releasedBracketFor()`. Sebelum perbaikan hasilnya `null`; sesudah perbaikan setting dirilis ditemukan.

## Keputusan
- `releasedBracketFor()` tidak memakai koleksi `$this->raceSettings` yang mungkin stale.
- Pencocokan langsung memakai query `EventCategoryRaceSetting::query()` dengan syarat:
  - `event_id` sama;
  - `category` sama;
  - `bracket_released_at` tidak null;
  - `race` termasuk mata lomba item kartu pembagian KU.
- Kategori, mata lomba, dan race kosong ditolak sebelum query; `race` kosong tetap tidak mendapat tautan.
- Kondisi rendering ADR 0107 dan matching per KU + mata lomba tidak diubah. Gender hanya diteruskan ke tautan bagan, bukan syarat rilis.
- Kondisi controller `EventRaceBracketController::show()` tetap `$canManage || $setting->isBracketReleased()`; tidak ada pelonggaran akses untuk peserta.

## Konsekuensi
- Tombol **Lihat Bagan Turnamen** tidak tertutup cache Eloquent kosong/stale.
- Lebih banyak query ringkas per item kartu pembagian KU, dengan jumlah blok yang kecil; tidak ada perubahan struktur database.
- Perubahan hanya memperbaiki pemilihan tautan; tidak mengubah pengaturan rilis, hasil babak, atau hak akses halaman bagan.
