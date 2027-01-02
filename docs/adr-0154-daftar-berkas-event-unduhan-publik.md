# ADR 0154: Daftar Berkas Event dengan Unduhan Publik

## Status
Diterima.

## Konteks
Tautan denah venue belum tersedia pada kartu di halaman Blade yang masih dipakai, dan penyelenggara membutuhkan tempat untuk membagikan berkas event seperti THB dan banner.

## Keputusan
- Tampilkan tautan denah pada kartu event yang didukung di halaman Blade dan React. Pendaftaran tidak perlu dibuka; tautan denah hanya ditampilkan untuk event non-iklan yang disetujui dan akun terverifikasi/admin.
- Tambahkan halaman berkas per event yang dapat dibuka publik; admin dan pemilik event terverifikasi dapat mengunggah berkas.
- Simpan berkas di disk privat dan layani sebagai unduhan dengan pemeriksaan status event, kepemilikan berkas, dan `nosniff`.
- Izinkan PDF, Excel `.xls`/`.xlsx`, serta gambar PNG/JPG/WEBP hingga 50 MB. Judul berkas diisi pengunggah.

## Konsekuensi
- Berkas event yang disetujui dapat dilihat dan diunduh siapa saja; berkas pada event belum disetujui hanya dapat dilihat pengelola event/admin.
- Halaman mendukung unggah dan unduh; pengeditan judul dan penghapusan berkas tidak termasuk perubahan ini.
- Denah tetap mengikuti perilaku yang ada dan belum disimpan permanen antar-sesi.
