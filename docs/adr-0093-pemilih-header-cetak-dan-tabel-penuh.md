# ADR 0093: Pemilih header cetak dan tabel selebar pratinjau

## Status
Diterima.

## Konteks
Tombol **Cetak A4** dan **Export PDF** masih berada di kepala halaman, bukan di
tabel peserta. Saat mencetak A4, beberapa kolom otomatis disembunyikan agar muat
kertas, sehingga hasilnya tidak sama dengan pratinjau di layar. Pemilik juga
meminta pengelola dapat memilih header mana yang ikut tercetak. Selain itu,
baris daftar urutan perlombaan masih terlalu tinggi.

## Keputusan
- Tombol **Cetak A4** dan **Simpan sebagai PDF** dipindahkan ke kanan atas
  kepala tabel peserta. Peserta biasa mendapat tombol cetak langsung dan tautan
  export biasa; admin/pemilik mendapat pemilih header sebelum mencetak.
- Pemilih header berisi semua kolom utama tabel peserta. Semua kolom tercentang
  secara bawaan. Kolom yang tidak dicentang tidak ikut tercetak.
- Untuk **Cetak A4**, pilihan diterapkan sebagai penanda cetak sementara pada
  header dan sel tabel, lalu dibersihkan lagi setelah dialog cetak selesai.
- Untuk **Simpan sebagai PDF**, pilihan dikirim ke halaman export sebagai query
  `columns[]`; halaman export menyembunyikan kolom yang tidak dipilih,
  menghitung ulang lebar kertas, lalu membuka pratinjau cetak.
- Aturan cetak yang otomatis menyembunyikan kolom `event-print-optional`
  dihapus. Tabel A4 kembali memakai lebar penuh dari kiri ke kanan, dan isi
  kolom yang dipilih yang menentukan hasil akhir.
- Baris daftar urutan perlombaan dirapatkan: padding `4px 8px`, jarak antarbaris
  `3px`, dan tinggi teks `1.35`.

## Konsekuensi
- Hasil cetak A4 mengikuti pilihan pengelola, bukan aturan kolom tersembunyi
  yang kaku.
- Mencetak terlalu banyak kolom sekaligus dapat membuat huruf kecil; pengelola
  dapat memilih kolom yang penting saja.
- Pemilih header hanya muncul untuk admin/pemilik. Peserta tetap memakai tombol
  cetak dan export biasa tanpa pilihan kolom.
- Tidak ada perubahan pada data peserta, tautan WhatsApp, status pembayaran,
  atau isi kolom itu sendiri.
