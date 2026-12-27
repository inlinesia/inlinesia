# ADR 0130: Skater Dikelompokkan Berdasarkan Club

## Status
Diterima.

## Konteks
Direktori menampilkan club dan daftar skater dalam satu daftar terpisah, sehingga hubungan skater dengan club tidak langsung terlihat. Skater yang tidak memiliki club juga perlu dibedakan dari skater yang berafiliasi dengan club.

## Keputusan
- Tampilkan skater yang dapat dilihat pengguna di dalam entri club masing-masing.
- Tampilkan skater tanpa club pada bagian terpisah setelah daftar club.
- Sertakan club dari hasil pencarian skater agar hasil tersebut tetap memiliki konteks.
- Pertahankan pembatasan akses daftar skater untuk pemilik akun, pemilik club, dan admin.

## Konsekuensi
Direktori lebih mudah dibaca berdasarkan afiliasi club. Pengunjung yang tidak berwenang tetap tidak melihat nama skater, dan fitur plugin atau perilaku lain di luar halaman direktori tidak diubah.
