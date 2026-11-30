# ADR 0068: Nomor BIB 4 digit untuk peserta lomba

## Status
Diterima.

## Konteks
Peserta lomba belum memiliki nomor BIB tetap yang dipakai saat perlombaan. Yang ada saat ini hanyalah `lane` (urutan start per babak) dan nomor urut baris tabel. Pemilik meminta BIB 4 digit yang diberikan otomatis saat pendaftaran disetujui.

## Keputusan
- Kolom `bib_number` (4 karakter, nullable) dan `bib_assigned_at` ditambahkan ke `event_registrations`, dengan constraint unik per `(event_id, bib_number)`.
- `AssignBibNumber` memberi nomor `0001`–`9999` berikutnya yang belum terpakai saat pembayaran/pendaftaran dikonfirmasi; nomor yang dilepas tidak dipakai ulang otomatis.
- BIB bisa diubah manual oleh pemilik/admin; harus 4 digit dan unik per event.
- Tombol **Generate ulang BIB** menyusun ulang BIB atlet yang sudah disetujui dari `0001`, tetapi diblokir bila ada atlet yang sudah punya hasil lomba.
- BIB tampil di kelola peserta, cetak/export, dasbor atlet, dan urutan lomba; dibedakan dari lane dan nomor urut tabel.
- Tema Ceria diterapkan pada input dan tombol BIB.

## Konsekuensi
- BIB bukan identitas global; event lain boleh memakai nomor yang sama.
- Perubahan BIB setelah ada hasil lomba ditolak sampai hasil direset.
- Tidak ada perubahan pada cara kerja lane atau susunan babak.
