# ADR 0152: Menambahkan Editor Denah Venue untuk Pemilik Event

## Status
Diterima.

## Konteks
Pemilik event membutuhkan akses langsung ke editor denah yang ada di `Downloads/Denah.html`, dan antarmukanya perlu mengikuti tema Inlinesia.

## Keputusan
- Menambahkan halaman editor denah React dengan fitur garis, objek, teks, skala, zoom, geser, ubah, duplikat, hapus, dan undo.
- Menautkan halaman dari kartu event yang dapat dikelola dan membatasi akses ke pemilik event yang disetujui serta admin.
- Menggunakan warna dan token komponen tema Inlinesia; denah tetap berupa kanvas putih agar garis dan objek terbaca.

## Konsekuensi
- Editor mengikuti file sumber: perubahan hanya tersedia selama halaman terbuka dan belum disimpan ke event atau database.
- Paket iklan dan event yang belum disetujui tidak menampilkan tombol editor dan tidak dapat membuka halamannya.
