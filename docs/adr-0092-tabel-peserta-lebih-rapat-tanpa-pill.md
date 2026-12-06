# ADR 0092: Tabel peserta lebih rapat tanpa pill kontak dan pembayaran

## Status
Diterima.

## Konteks
Tabel peserta pengelola menampilkan nomor WhatsApp sebagai tombol kecil dengan
border dan latar, status pembayaran sebagai pill berbingkai, serta jarak atas
bawah baris yang cukup longgar. Pemilik meminta kontak cukup berupa teks biru
yang dapat diklik, status pembayaran cukup teks tebal hijau/merah, dan baris
tabel lebih rapat.

## Keputusan
- Nomor WhatsApp tetap memakai tautan `wa.me`, tetapi tidak lagi dibungkus
  tombol. Tautan memakai kelas `event-roster-contact-link`: teks biru, tanpa
  border, latar, atau padding.
- Status pembayaran tidak lagi memakai `event-payment-status`. Teksnya memakai
  `event-roster-payment-state` dengan `is-paid` berwarna hijau atau `is-unpaid`
  berwarna merah, dan tetap ditebalkan.
- Padding vertikal baris tabel dikurangi menjadi `2px` dan tinggi baris
  dirapatkan menjadi `1.25`.
- Gaya yang sama dipakai pada tabel daftar peserta dan halaman export supaya
  hasil cetak tidak berbeda dari layar. Saat dicetak, tautan kontak tetap
  berwarna hitam seperti aturan cetak sebelumnya.
- Tautan WhatsApp, teks status, dan seluruh data peserta tidak berubah.

## Konsekuensi
- Baris tabel lebih pendek sehingga lebih banyak peserta terlihat tanpa
  menggulir.
- Kontak dan status pembayaran lebih mudah dipindai, tetapi tidak lagi terlihat
  seperti tombol atau badge.
- Tidak ada perubahan pada alamat tautan, status di database, atau aksi tabel.
