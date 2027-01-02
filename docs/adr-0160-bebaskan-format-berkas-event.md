# ADR 0160: Bebaskan Format Berkas Event

## Status
Diterima.

## Konteks
Halaman berkas event sebelumnya meminta judul terpisah dari nama file dan hanya menerima PDF, Excel, serta gambar. Pengguna meminta unggahan format apa pun termasuk Word, dengan nama file sebagai identitas berkas.

## Keputusan
- Hapus kolom judul manual dan tampilkan nama asli berkas sebagai nama unduh.
- Terima semua format file yang berhasil diunggah, sambil mempertahankan batas ukuran 50 MB.
- Tetap simpan di disk privat dan sajikan sebagai unduhan lampiran dengan `nosniff`.

## Konsekuensi
- Nama yang diunggah otomatis menjadi nama yang dilihat dan diunduh pengguna; judul internal diisi dari nama file demi kompatibilitas skema.
- Pengaturan autentikasi dan izin unggah/unduh tidak berubah.
