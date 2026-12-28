# ADR 0134: Histori Juara React

## Status
Diterima.

## Konteks
Beranda, daftar kejuaraan, dan direktori sudah memiliki versi React yang disajikan melalui route Laravel dan wrapper Blade. Histori juara masih hanya ditampilkan dalam Blade sehingga belum mengikuti urutan perpindahan halaman publik ke React.

## Keputusan
- Menambahkan halaman histori juara React di `/react/juara` dan tautan ke halaman tersebut dari versi Blade.
- Menggunakan data histori hasil yang sudah tersedia dari `ChampionHistory` dan menyajikan hanya hasil publik yang sama.
- Memindahkan filter tahun, event, KU, mata lomba, serta pencarian atlet/klub menjadi state React.
- Memperbaiki cache histori agar nilai cache lama dengan tipe tidak valid dibangun ulang, bukan menyebabkan HTTP 500.
- Mempertahankan route dan tampilan Blade yang sudah ada.

## Konsekuensi
Histori juara dapat diakses dalam versi React maupun Blade. Data NIK dan informasi sensitif lain tidak ditambahkan ke props React. Halaman tetap memakai sumber histori dan aturan hasil lomba yang sudah ada, sementara cache lama yang rusak dipulihkan otomatis saat dibaca.
