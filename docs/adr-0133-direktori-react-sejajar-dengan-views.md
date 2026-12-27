# ADR 0133: Direktori React Sejajar dengan Views

## Status
Diterima.

## Konteks
Beranda dan daftar kejuaraan sudah memiliki versi React terpisah yang disajikan melalui route dan layout Blade. Direktori klub serta peserta masih hanya tersedia dalam Blade, sehingga perlu variasi React yang mengikuti pola yang sama tanpa mengubah aturan akses atlet.

## Keputusan
- Menambahkan route React `/react/direktori` untuk direktori publik.
- Memindahkan sumber komponen React direktori ke `resources/react/pages/` dan mempertahankan wrapper Blade di `resources/views/react/`.
- Menambahkan tautan versi React pada halaman direktori Blade yang sudah ada.
- Menyediakan data React terstruktur tanpa membocorkan daftar atlet kepada tamu atau akun yang tidak berwenang.
- Membiarkan pencarian, tautan WhatsApp, data klub, dan halaman pendafataran berjalan melalui route Laravel yang ada.

## Konsekuensi
Direktori kini memiliki versi Blade dan React yang dapat dipilih pengguna. Privasi dan otorisasi peserta tetap diterapkan di controller sebelum data dikirim ke React. Perubahan ini tidak mengganti atau menghapus alur Blade serta tidak mengubah aturan bisnis pendaftaran klub atau atlet.
