# ADR 0109: Eksekusi keputusan atlet langsung di baris atlet pada bagan turnamen

## Status
Diterima.

## Konteks
Penggabungan halaman Kelola hasil/Hari Lomba ke bagan turnamen (f021a33) menaruh tombol cepat sebagai overlay `quick-action` yang tersembunyi (`opacity: 0`) sampai baris atlet disorot kursor, memakai warna templat gelap di latar terang, dan menaruh dropdown eksekusi sebagai daftar terpisah di bawah tiap kotak heat. Lebih jauh, slot penyisihan diurutkan ulang per BIB atlet, bukan mengikuti heat asli, sehingga atlet bisa tampil di heat yang salah dan tombol cepatnya gagal menemukan dropdown status pada formulir heat tersebut (handler berhenti diam-diam). Bila heat belum tersusun, `entry_id` kosong sehingga tombol dan formulir eksekusi hilang tanpa penjelasan.

## Keputusan
- Slot bagan mengikuti heat asli bila heat sudah tersusun: urutan nomor heat lalu lane, dan ukuran kotak heat sama dengan isi heat asli. Atlet berkategori yang belum masuk heat mana pun tetap tampil sekali di akhir tanpa entry.
- Dropdown status, isian posisi/waktu, dan tombol cepat (Finis, Tidak muncul, DNF, DSQ, Ulangi, Tunda) berada di baris atlet yang sama dan selalu terlihat untuk pengelola; formulir eksekusi membungkus seluruh daftar slot heat tersebut.
- Tombol Tunda memakai formulir eksternal yang ditautkan lewat atribut `form=` (mengikuti pola halaman Hari Lomba) agar tidak bersarang di dalam formulir eksekusi.
- Bila heat belum tersusun atau atlet belum masuk heat, pengelola melihat catatan "Belum bisa dieksekusi dari bagan" dan tombolnya tidak dirender, menggantikan hilangnya kontrol secara diam-diam.
- JS tombol cepat bagan mencari dropdown pada baris atletnya sendiri (cadangan: formulir eksekusi heat), mengosongkan posisi untuk status bukan finis, dan mengisi posisi kosong pertama untuk status finis.
- Endpoint eksekusi heat bagan (`executeHeat`) tidak diubah; peserta tetap tidak melihat kontrol eksekusi apa pun.

## Konsekuensi
- Pengelola dapat mengeksekusi keputusan tiap atlet langsung dari bagan turnamen di desktop maupun layar sentuh, dan hasil tersimpan melalui endpoint yang sama seperti sebelumnya.
- Urutan atlet pada kotak penyisihan kini sama dengan susunan lane di halaman Kelola hasil; pengaturan orang-per-heat pada bagan tidak lagi membagi ulang heat yang sudah tersusun (heat asli yang dipakai).
- Halaman Kelola hasil/Hari Lomba tidak diubah; tombol "Kelola hasil" pada kepala bagan tetap menjadi jalan untuk menyusun peserta sebelum eksekusi dari bagan bisa dilakukan.
