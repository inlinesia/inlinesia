# ADR 0163: Penanganan Gagal Kirim Email Verifikasi

## Status
Diterima.

## Konteks
Pengiriman email verifikasi berlangsung setelah akun disimpan. Bila transport email gagal, permintaan dapat berakhir dengan error meskipun akun sudah tersimpan, sehingga pengguna dapat mencoba mendaftar ulang dan menemui penolakan email duplikat.

## Keputusan
- Tangani kegagalan transport email secara spesifik saat pendaftaran dan saat mengirim ulang tautan verifikasi.
- Laporkan exception, tetapi lanjutkan sesi pengguna saat pendaftaran berhasil menyimpan akun.
- Tampilkan peringatan yang menjelaskan bahwa akun tetap tersimpan dan pengiriman dapat dicoba lagi.

## Konsekuensi
- Gangguan transport email tidak lagi mengubah pendaftaran yang sudah tersimpan menjadi halaman error umum.
- Exception non-transport tetap ditangani oleh alur error Laravel agar kesalahan aplikasi tidak disamarkan.
- Mekanisme dan konfigurasi pengiriman email tidak diubah.
