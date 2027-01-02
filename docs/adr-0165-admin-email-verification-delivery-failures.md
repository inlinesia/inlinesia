# ADR 0165: Tangani Gagal Kirim Verifikasi dari Admin

## Status
Diterima.

## Konteks
Pengiriman verifikasi email melalui SMTP dapat gagal setelah perubahan akun tersimpan. Aksi kirim ulang dari halaman admin sebelumnya tidak menangani kegagalan transport sehingga admin mendapat halaman error. Log produksi menunjukkan sertifikat TLS yang diterima tidak cocok dengan host SMTP `smtp.gmail.com`.

## Keputusan
- Tangani `TransportExceptionInterface` saat email akun berubah maupun saat admin mengirim ulang tautan verifikasi.
- Laporkan exception dan tampilkan peringatan bahwa data akun tetap tersimpan, tetapi email belum berhasil dikirim.
- Tampilkan pesan status dan peringatan pada halaman daftar akun Blade.
- Pertahankan konfigurasi SMTP dan validasi sertifikat TLS; perbaikannya memerlukan host relay yang benar dari penyedia hosting.

## Konsekuensi
- Kegagalan transport tidak lagi menyebabkan halaman error pada aksi verifikasi admin.
- Email hanya dapat terkirim setelah konfigurasi SMTP/relay produksi cocok dengan sertifikat host dan kredensial yang sah.
- Kegagalan non-transport tetap diteruskan ke penanganan error Laravel.
