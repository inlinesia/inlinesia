# ADR 0132: Daftar Kejuaraan React Sejajar dengan Views

## Status
Diterima.

## Konteks
Sumber React beranda perlu berada di `resources/react/`, sejajar dengan `resources/views/`. Pengguna juga ingin menerapkan halaman React berikutnya tanpa mengganti halaman Blade atau memutus alur Laravel yang sudah berjalan.

## Keputusan
- Pindahkan sumber React beranda ke `resources/react/` dan gunakan satu entrypoint Vite dengan pemuatan halaman React terpisah.
- Sediakan halaman React daftar kejuaraan pada `/react/kejuaraan`, memakai data acara, aturan akses, sponsor, dan endpoint Laravel yang sama seperti daftar Blade.
- Pertahankan halaman Blade dan tambahkan tautan menuju versi React.
- Gunakan layout Blade dan komponen header/footer React bersama agar kedua halaman React tetap konsisten.

## Konsekuensi
Beranda dan daftar kejuaraan dapat dijalankan berdampingan dengan versi Blade, dan halaman React baru dapat ditambahkan sebagai modul terpisah. Halaman publik lain belum dipindahkan atau dibuat ulang.
