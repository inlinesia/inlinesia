# ADR 0091: Pemberitahuan daftar belum dirilis dan admin sebagai pengelola penuh

## Status
Diterima.

## Konteks
Peserta yang membuka daftar peserta sebelum pemilik merilisnya mendapat
respons `404`, seolah event atau halaman tidak ada. Padahal daftarnya hanya
belum dirilis dan peserta berhak mendapat keterangan yang jelas. Di sisi lain,
admin sudah dapat membuka sebagian besar halaman pengelolaan event milik orang
lain, tetapi rilis daftar peserta masih dibatasi hanya untuk pemilik event dan
form rilisnya disembunyikan dari admin.

## Keputusan
- Akun yang bukan pengelola event dan membuka daftar atau export peserta yang
  belum dirilis mendapat halaman pemberitahuan **Daftar peserta belum dirilis**,
  bukan `404`. Halaman itu tidak memuat nama atau data peserta.
- Admin diperlakukan sebagai pengelola penuh pada halaman peserta, termasuk
  untuk event yang belum dirilis atau belum disetujui. Pemilik event tetap
  dapat membuka daftarnya sendiri.
- Rilis daftar peserta memakai pemeriksaan `Event::isManagedBy()`, sehingga
  admin dapat melakukan hal yang sama dengan pemilik event.
- Form rilis daftar ditampilkan kepada pengelola event, bukan lagi hanya ketika
  `submitted_by` sama dengan akun yang sedang masuk.
- Tautan daftar peserta di dasbor untuk admin tetap tersedia tanpa menunggu
  status rilis, dan tombol buka/tutup pendaftaran mengikuti akses pengelola.
- Aturan paket iklan, validasi data, dan alur status event tetap berlaku;
  perubahan ini mengatur akses dan pemberitahuan, bukan memaksa proses bisnis
  yang belum siap.

## Konsekuensi
- Peserta tidak lagi mengira halaman hilang saat daftar memang belum dirilis.
- Admin dapat melihat dan mengelola daftar peserta event milik pengelola lain,
  termasuk merilis atau menarik rilisnya.
- Tidak ada data peserta yang bocor lewat halaman pemberitahuan.
- Halaman export juga memakai pemberitahuan yang sama, sehingga tautan langsung
  tidak lagi menghasilkan `404`.
