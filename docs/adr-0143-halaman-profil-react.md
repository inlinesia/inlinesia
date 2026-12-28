# ADR 0143: Halaman Profil Akun React

## Status
Diterima.

## Konteks
Rencana kerja React Inlinesia mencatat halaman akun berikutnya setelah alur masuk/daftar/verifikasi email: profil akun (`/profil`). Versi Blade sudah ada di `resources/views/auth/profile.blade.php` dengan data ringkasan akun, notifikasi, pengajuan event, dan form pembaruan profil + kata sandi. Logika ada di `ProfileController::show`/`update` dengan middleware `auth`.

## Keputusan
- Menambahkan route `react.profile.show` (GET) dan `react.profile.update` (PUT) di dalam grup middleware `auth` pada `routes/web.php`.
- Menambahkan method `reactShow` di `ProfileController.php` yang mengirim props minimal: `account` (nama, email, peran, label peran, status admin utama, status verifikasi, kontak), `oldInput`, `errors`, `validationErrors`, `statusMessage`, `submissions`, `notifications`, `user`, `routes` (termasuk `update`, `verification`, `adminDashboard`), `csrfToken`, `logoUrl`, dan `mainWebSponsors`.
- `update()` tetap satu-satunya penanganan pembaruan; redirect ke `react.profile.show` bila dipanggil dari route React, atau `profile.show` untuk versi Blade. Validasi dan aturan password tidak berubah.
- Menambahkan view wrapper `resources/views/react/profile.blade.php` dan loader `profile` di `resources/react/app.jsx`.
- Menambahkan halaman `resources/react/pages/ProfilePage.jsx` dengan field yang sama seperti versi Blade: ringkasan akun, notifikasi, pengajuan event, form nama/WhatsApp/klub/alamat, serta field ubah kata sandi (opsional), email dan jenis akun read-only.
- Menambahkan tautan "Buka versi React" di halaman profil Blade lama, dan mengarahkan tautan verifikasi email di profil React ke `react.verification.notice`.
- Menambahkan test di `tests/Feature/ReactProfilePageTest.php` untuk akses tamu, render props, pembaruan profil, dan error validasi yang kembali ke halaman React.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback.
- Middleware `auth`, validasi, aturan kata sandi, dan pesan error Laravel tidak berubah.
- Halaman React lain (dasbor peserta, halaman pengelolaan event, admin) belum disentuh.
