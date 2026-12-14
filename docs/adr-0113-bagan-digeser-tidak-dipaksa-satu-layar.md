# ADR 0113: Bagan digeser kiri-kanan, nama atlet tidak dipatahkan per huruf

## Status
Diterima.

## Konteks
Papan bagan dipaksa selebar layar (`width: 100%`, `min-width: 0`) sehingga semua kolom babak berbagi ruang yang sama. Saat layar diperbesar (zoom) atau sempit, kolom menyempit dan nama atlet yang memakai `overflow-wrap: anywhere` terpotong per karakter sampai bertumpuk vertikal. Pemilik proyek memutuskan denah bagan tidak perlu dipaksa tampil penuh dalam satu layar; bagan boleh digeser ke kanan dan kiri.

## Keputusan
- Papan bagan diberi lebar minimum 1400px dan membiarkan pembungkusnya (`bracket-scroll-wrapper`, sudah `overflow-x: auto`) digeser kiri-kanan pada layar yang lebih sempit atau saat di-zoom.
- Pematahan kata nama atlet, nama podium, dan judul babak diganti dari `overflow-wrap: anywhere` menjadi `break-word`, dan nama atlet diberi lebar dasar minimum 84px.
- Baris atlet boleh melingkar (`flex-wrap: wrap`) sehingga kontrol dropdown berpindah ke baris berikutnya alih-alih menghancurkan nama, bila ruang tetap tidak cukup.
- Saat mencetak, lebar minimum papan dimatikan kembali (`min-width: 0` pada `@media print`) seperti perilaku cetak sebelumnya.

## Konsekuensi
- Nama atlet tetap terbaca kata demi kata pada zoom berapa pun; tampilannya kini menggeser, bukan menyempit.
- Pada layar besar bagan tetap memenuhi lebar layar seperti sebelumnya.
