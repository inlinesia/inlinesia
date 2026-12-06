# ADR 0088: BIB hanya diberikan sekali saat pelunasan

## Status
Diterima.

## Konteks
ADR 0068 memberi BIB saat pendaftaran dikonfirmasi, tetapi nomor masih bisa
diubah manual dan disusun ulang lewat tombol **Generate ulang BIB**. Pemilik
menetapkan aturan baru: BIB didapat hanya ketika atlet lunas, urutannya mengikuti
waktu pelunasan dari yang paling awal, dan nomor yang sudah diberikan tidak boleh
berubah lagi.

## Keputusan
- BIB tetap diberikan otomatis saat sisa pembayaran mencapai nol pada konfirmasi
  pembayaran. Pembayaran sebagian belum menghasilkan BIB.
- Nomor berikutnya diambil dari BIB tertinggi event ditambah satu, sehingga
  pelunasan yang lebih dulu selalu mendapat nomor lebih rendah.
- Pemberian BIB mengunci baris event agar dua pelunasan yang hampir bersamaan
  tidak mendapat nomor yang sama.
- BIB yang sudah ada dikembalikan apa adanya. Tidak ada lagi jalur ubah manual
  maupun susun ulang.
- Rute `events.registrations.bib.update` dan `events.registrations.bib.generate`,
  method controller, method `updateManual()`/`regenerate()`, form input **Simpan**,
  dan tombol **Generate ulang BIB** dihapus.
- CSS khusus form BIB di tema dasar dan tema Ceria ikut dihapus.
- Tidak ada backfill data: produksi sudah diperiksa dan tidak memiliki peserta
  lunas yang BIB-nya kosong.
- Ketentuan ubah manual dan susun ulang pada ADR 0068 digantikan oleh keputusan
  ini.

## Konsekuensi
- Urutan BIB sekarang ditentukan oleh urutan pelunasan, bukan urutan pendaftaran.
- Kesalahan nomor BIB tidak dapat diperbaiki dari halaman daftar peserta karena
  nomor bersifat permanen.
- BIB lama pada data produksi tidak berubah.
- Kapasitas BIB tetap 4 digit, yaitu maksimal `9999` per event.
- Tidak ada perubahan pada tampilan kolom BIB, cetak/export, lane, atau susunan
  babak.
