# ADR 0099: Bagan turnamen bergaya piramid dan podium dari Bagan.html

## Status
Diterima.

## Konteks
Pemilik menambahkan `resources/views/verified/events/participants/Bagan.html` sebagai contoh desain bagan: kolom babak bergaya putih-hitam tegas, kartu pengaturan per babak, kotak heat berisi baris peserta, tanda lolos, kolom podium juara, dan garis penghubung SVG. Halaman bagan di aplikasi sebelumnya masih memakai daftar kotak sederhana. Pemilik meminta desain itu dipakai di `/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan` dan meminta filter KU + mata lomba dihapus karena halaman dibuka dari baris pembagian KU di daftar peserta yang sudah membawa kategori dan mata lomba tersebut.

## Keputusan
- Tampilan bagan mengikuti `Bagan.html`: header tegas, area geser horizontal, kolom tahap, kartu pengaturan ringkas, kotak heat, baris slot peserta, kolom podium Juara 1/2/3, dan garis penghubung SVG antar kotak.
- Seluruh gaya dibatasi ke `.tournament-bracket-page` supaya tema halaman lain tidak berubah. Gaya ditulis di dalam `@section('content')` karena layout publik tidak menyediakan stack `styles`.
- Bagan dirender dari data sungguhan, bukan simulasi:
  - Babak awal memakai entry heat yang sudah tersusun; bila belum tersusun, atlet yang sudah dikategorikan dibagi ke heat sesuai `runners_per_heat`.
  - Babak berikutnya memakai heat yang sudah ada; bila belum ada, kursi kosong digambar dari perkiraan kursi setting.
  - Podium diisi dari hasil final yang sudah finis, diurutkan berdasarkan posisi finis sebanyak `champion_count`.
- Filter/tab KU dan mata lomba dihapus dari halaman bagan. Kategori dan mata lomba tetap dibaca dari query string yang dikirim tombol bagan di halaman daftar peserta, dengan nilai pertama sebagai fallback bila dibuka langsung.
- Tombol yang tidak relevan dari contoh HTML (generate/reset bagan, isi nama contoh, reset lolos) tidak dipindahkan karena datanya berasal dari pendaftaran. Yang dipertahankan hanya tombol cetak/PDF.
- Bagian ini hanya membaca; perubahan hasil tetap dilakukan di halaman hari lomba yang ditautkan dari header.

## Konsekuensi
- Bagan langsung menampilkan atlet yang sudah dikategorikan walaupun grup/heat belum disusun.
- Garis penghubung digambar ulang di sisi klien saat halaman dimuat dan saat ukuran layar berubah; tanpa JavaScript bagan tetap terbaca, hanya garisnya tidak muncul.
- Tidak ada perubahan pada penyimpanan setting, grup, babak, atau hasil perlombaan.
- Contoh `Bagan.html` hanya menjadi acuan desain dan tidak ikut dirender oleh aplikasi.
