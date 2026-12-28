# ADR 0138: Form Pendaftaran Klub React

## Status
Diterima.

## Konteks
Rencana kerja React Inlinesia mencatat halaman publik berikutnya setelah form sponsor event adalah form pendaftaran klub (`/direktori/daftar-klub`). Form versi Blade sudah ada dan dipakai, dengan validasi, pemeriksaan duplikat nama klub, dan penyimpanan di `DirectoryController`.

## Keputusan
- Menambahkan route `react.directory.clubs.create` (GET) dan `react.directory.clubs.store` (POST, throttle `6,1`) di `routes/web.php`.
- Menambahkan method `reactCreateClub` di `DirectoryController.php` yang mengirim props minimal: `oldInput`, `errors`, `validationErrors`, `user`, `routes`, `csrfToken`, `logoUrl`, dan `mainWebSponsors`.
- `storeClub` tetap menjadi satu-satunya penanganan penyimpanan; redirect ke `react.directory.index` bila dipanggil dari route React, atau `directory.index` untuk versi Blade.
- Menambahkan view wrapper `resources/views/react/directory-club.blade.php` dan loader `directory-club` di `resources/react/app.jsx`.
- Menambahkan halaman `resources/react/pages/DirectoryClubPage.jsx` dengan field yang sama seperti versi Blade (nama, kota opsional, nama kontak, WhatsApp, email opsional, deskripsi opsional).
- Mengarahkan tautan "Daftarkan club" di halaman direktori React ke route React, dan menambahkan tautan "Buka versi React" di form Blade lama.
- Menambahkan test di `tests/Feature/DirectoryTest.php` untuk render halaman React, pengisian awal data pengguna yang masuk, validasi, dan penyimpanan klub.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback.
- Kontrak validasi Laravel, pesan error, dan aturan duplikat nama klub tidak berubah.
- Daftar klub dan pencarian tetap di halaman direktori; halaman ini hanya menangani pendaftaran klub baru.
- Halaman React lain (form edit klub, form pendaftaran peserta, form lomba) belum disentuh.
