# ADR 0102: Rilis bagan turnamen dan tombol lihat bagan untuk peserta

## Status
Diterima.

## Konteks
Halaman bagan turnamen hanya bisa dibuka pengelola event. Pemilik meminta tombol **Simpan** di halaman bagan: setelah disimpan, bagan harus tampil untuk role peserta atau memunculkan tombol **Lihat Bagan Turnamen**. Rilis urutan lomba yang sudah ada (`released_at`) tidak dipakai ulang karena rilis bagan perlu bisa ditarik sendiri tanpa ikut menyembunyikan urutan lomba.

## Keputusan
- Tambah kolom `bracket_released_at` (nullable) pada `event_category_race_settings` lewat migrasi baru.
- `EventCategoryRaceSetting::isBracketReleased()` membaca kolom itu; `Event::releasedBracketFor()` mencocokkan setting rilis dengan KU dan salah satu mata lomba pendaftaran peserta.
- Halaman bagan menampilkan kartu **Bagikan bagan ke peserta** dengan tombol **Simpan bagan** untuk pengelola. Menekan tombol menyimpan `bracket_released_at = now()`; tombol berubah menjadi **Tarik bagan** untuk membatalkan rilis.
- Route `POST /dasbor-peserta/kejuaraan/{event}/perlombaan/bagan` (`owner.events.race.bracket.release`) hanya menerima pengelola (pemilik event yang disetujui atau admin).
- Peserta biasa boleh membuka halaman bagan yang sama hanya jika setting KU + mata lomba itu sudah dirilis. Pada tampilan peserta, form simpan dan tautan kelola hasil disembunyikan, dan tautan kembali menuju dasbor.
- Dasbor peserta menampilkan tombol **Bagan** pada baris pendaftaran bila bagan untuk KU + mata lomba pendaftaran itu sudah dirilis. Tautan membawa KU, mata lomba, dan gender peserta.

## Konsekuensi
- Bagan bisa dibagikan atau ditarik tanpa mengubah status rilis urutan lomba.
- Peserta hanya bisa membuka bagan yang memang sudah disimpan panitia; URL tanpa rilis tetap 403.
- Rilis bersifat per KU + mata lomba, bukan per gender; gender hanya menyaring isi bagan yang dibuka.
- Tidak ada perubahan pada data grup, babak, atau hasil perlombaan.
