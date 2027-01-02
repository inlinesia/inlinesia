# ADR 0158: Izinkan Daftar Elemen Denah Kosong

## Status
Diterima.

## Konteks
Validasi penyimpanan mensyaratkan setiap daftar garis, objek, dan catatan berisi minimal satu elemen. Akibatnya, denah yang hanya memiliki garis atau objek ditolak dengan HTTP 422 meski struktur datanya lengkap.

## Keputusan
- Wajibkan setiap daftar garis, objek, dan catatan hadir serta bertipe array, tetapi izinkan array kosong.
- Pertahankan validasi bentuk dan batas jumlah setiap elemen yang dikirim.

## Konsekuensi
- Pengelola dapat menyimpan denah yang baru berisi satu jenis elemen dan melanjutkan pengeditan kemudian.
- Format data dan otorisasi penyimpanan tidak berubah.
