# ADR 0135: Halaman Lisensi React

## Status
Diterima.

## Konteks
Halaman lisensi masih hanya tersedia sebagai Blade, sedangkan halaman publik lain sudah memiliki versi React yang terpisah. Pemilik ingin melanjutkan perpindahan halaman secara bertahap tanpa menghapus halaman lama.

## Keputusan
- Menambahkan route `/react/lisensi`, wrapper Blade, dan komponen React untuk isi halaman lisensi.
- Mempertahankan harga, ketentuan, kontak, dan tautan sponsor yang sama dengan halaman Blade.
- Menambahkan tautan dari halaman Blade ke versi React.
- Memakai gaya halaman lisensi yang sudah ada agar tampilan konsisten.

## Konsekuensi
Halaman lisensi tersedia dalam versi Blade dan React. Alur pengajuan sponsor tetap ditangani route Laravel yang sudah ada. Perubahan ini tidak mengubah harga, ketentuan, atau perilaku backend.
