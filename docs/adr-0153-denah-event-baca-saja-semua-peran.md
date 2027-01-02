# ADR 0153: Membuka Denah Event untuk Dilihat Semua Peran

## Status
Diterima.

## Konteks
Tautan denah hanya ditampilkan pada kartu event pemilik/admin, dan pengguna lain tidak dapat membuka denah event yang telah disetujui.

## Keputusan
- Menampilkan tautan denah pada kartu event tersedia untuk semua peran yang dapat membuka dasbor.
- Mengizinkan semua pengguna terverifikasi melihat denah event yang disetujui; aksi edit tetap khusus pemilik event dan admin.
- Pada mode baca saja, kontrol gambar dan edit dinonaktifkan, sementara zoom dan geser tetap tersedia.

## Konsekuensi
- Paket iklan dan event belum disetujui tetap tidak dapat dibuka oleh pengguna selain admin.
- Editor masih bersifat sementara selama halaman terbuka; penyimpanan denah ke database tidak termasuk perubahan ini.
