# ADR 0136: Form Sponsor Website React

## Status
Diterima.

## Konteks
Form sponsor website masih hanya tersedia sebagai Blade, sementara pemilik ingin melanjutkan pemindahan halaman publik ke React secara bertahap. Proses pengajuan tetap harus memakai validasi, unggahan logo, penyimpanan, dan notifikasi Laravel yang sudah berjalan.

## Keputusan
- Menambahkan halaman React `/react/sponsor/web` dengan wrapper Blade dan loader halaman.
- Menyediakan route POST React yang memakai `SponsorWebRequest` dan penyimpanan yang sama dengan form lama.
- Mengembalikan pengajuan React ke halaman React setelah berhasil, serta meneruskan input lama dan error validasi Laravel.
- Menghubungkan halaman Blade sponsor dan CTA sponsor pada halaman Lisensi React ke form React.
- Memakai ulang kelas dan gaya form sponsor yang sudah ada.

## Konsekuensi
- Halaman Blade dan alur POST lamanya tetap tersedia sebagai fallback.
- Sponsor event dan aturan bisnis sponsor tidak diubah.
- Perubahan diverifikasi lokal; deploy ke server tidak dilakukan pada tugas ini.
