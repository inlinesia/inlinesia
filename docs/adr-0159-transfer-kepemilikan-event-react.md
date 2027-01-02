# ADR 0159: Transfer Kepemilikan Event React

## Status
Diterima.

## Konteks
Dasbor peserta React menampilkan pengelolaan event, tetapi admin masih harus kembali ke Blade untuk mengalihkan event yang belum memiliki pemilik atau masih dimiliki admin. Aksi ini mengubah pemilik event, sehingga endpoint tetap harus dibatasi untuk admin dan penerima harus mengikuti validasi yang berlaku.

## Keputusan
- Menambahkan form transfer pada kartu event yang boleh dialihkan di dasbor React.
- Menampilkan pilihan hanya kepada admin, dan hanya untuk event tanpa pemilik atau yang pemiliknya admin.
- Menggunakan route PATCH admin dengan pemeriksaan, validasi, serta penyimpanan Laravel yang sudah ada; setelah sukses, kembali ke dasbor React.
- Menyaring penerima ke akun terverifikasi selain admin yang sedang login, sesuai perilaku Blade.
- Menambahkan konfirmasi sebelum form transfer dikirim.

## Konsekuensi
- Admin dapat menyelesaikan transfer dari dasbor React tanpa mengubah proses backend.
- Form transfer Blade lama tetap tersedia; data massal admin tidak termasuk dalam perubahan.
- Implementasi dan build diverifikasi lokal; deploy tidak dilakukan.
