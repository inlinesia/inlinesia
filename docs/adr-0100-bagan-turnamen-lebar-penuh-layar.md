# ADR 0100: Bagan turnamen memenuhi lebar layar dan menyesuaikan saat di-zoom

## Status
Diterima.

## Konteks
Setelah desain piramid dipasang, kolom bagan masih memakai lebar tetap (280px untuk tiap tahap dan 350px untuk podium) dengan jarak antar kolom 68px. Totalnya melebihi lebar layar biasa sehingga bagan terdorong ke kanan dan harus digeser. Pemilik meminta ukuran bagan menyesuaikan lebar layar penuh dari kiri ke kanan, termasuk ketika layar di-zoom.

## Keputusan
- `.tournament-bracket-page` tidak lagi dibatasi 1280px; halaman memakai lebar penuh.
- `.bracket-board` memakai `width: 100%` dengan jarak antar kolom `clamp(8px, 1.6vw, 68px)`.
- Setiap `.stage-column` memakai `flex: 1 1 0` dan `min-width: 0`, sehingga kelima kolom berbagi ruang yang tersedia; kolom podium sedikit lebih lebar (`flex: 1.2 1 0`).
- Semua elemen di dalam halaman memakai `box-sizing: border-box`, dan input pengaturan diberi `min-width: 0`, supaya isi kolom tidak memaksa lebar melebihi layar.
- Pada layar sempit (zoom tinggi), grid pengaturan menjadi satu kolom, teks dan badge mengecil, kartu podium ditumpuk vertikal, dan tanda “Lolos” disembunyikan karena baris sudah ditandai warna.
- Garis penghubung SVG tetap digambar ulang saat halaman dimuat dan saat ukuran layar berubah (zoom memicu perubahan ukuran).

## Konsekuensi
- Bagan selalu muat dari kiri ke kanan pada lebar layar yang diuji (1440, 1024, 768, dan 560 piksel) tanpa geser horizontal.
- Pada layar sangat sempit isi kolom menjadi lebih kecil dan lebih tinggi, tetapi tetap terbaca dan tidak terpotong.
- Tidak ada perubahan pada data, penyimpanan setting, atau perilaku babak.
