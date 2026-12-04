# ADR 0084: Integrasi OAuth Canva untuk Template Sertifikat

## Status
Diterima.

## Konteks
Admin membutuhkan cara menghubungkan satu akun Canva Pro bersama dan memilih Brand Template yang dapat digunakan pada halaman sertifikat. Canva API memerlukan aplikasi Developer terdaftar, OAuth, serta penyimpanan token yang aman.

## Keputusan
- Menambahkan konfigurasi Client ID dan Client Secret Canva melalui environment, tanpa menyimpan kredensial nyata di repositori.
- Menghubungkan akun Canva bersama memakai OAuth authorization code dengan PKCE dan validasi state.
- Menyimpan access token serta refresh token dalam bentuk terenkripsi, lalu mengambil daftar Brand Template dan data field Autofill melalui Canva REST API.
- Menampilkan status koneksi, petunjuk callback, preview thumbnail, dan pemilihan template pada halaman sertifikat admin.

## Konsekuensi
- Admin dapat menghubungkan akun bersama dan memilih Brand Template yang memiliki data field Autofill.
- Aplikasi Canva Developer harus didaftarkan dan URL callback harus dikonfigurasi sebelum koneksi dapat digunakan.
- Pembuatan desain Autofill dan ekspor sertifikat belum termasuk perubahan ini; template terpilih saat ini hanya disimpan dan ditampilkan.
