# ADR 0142: Halaman Autentikasi React (Masuk, Daftar, Verifikasi Email)

## Status
Diterima.

## Konteks
Rencana kerja React Inlinesia mencatat alur akun berikutnya setelah form pendaftaran lomba: halaman masuk (`/masuk`), daftar akun (`/daftar`), dan verifikasi email (`/email/verify`). Versi Blade sudah ada dan seluruh logika autentikasi berada di `AuthenticatedSessionController`, `RegisteredUserController`, dan `EmailVerificationController`, termasuk middleware `guest`/`auth` dan throttle `6,1`.

## Keputusan
- Menambahkan route React di `routes/web.php`:
  - Di grup `guest`: `react.login` (GET), `react.login.store` (POST, throttle `6,1`), `react.register` (GET), `react.register.store` (POST, throttle `6,1`).
  - Di grup `auth`: `react.verification.notice` (GET). Verifikasi tautan dan kirim ulang tetap memakai `verification.verify` dan `verification.send` yang sudah ada.
- Menambahkan method `reactCreate` di `AuthenticatedSessionController` dan `RegisteredUserController`, serta `reactNotice` di `EmailVerificationController` yang mengirim props minimal (`oldInput`, `errors`, `validationErrors`, `statusMessage`, `user`, `routes`, `csrfToken`, `logoUrl`, `mainWebSponsors`; khusus register `roles` tanpa admin; khusus verifikasi `email`).
- Logika login/register tetap memakai method `store` yang ada. Registrasi dari route React redirect ke `react.verification.notice`; versi Blade tetap ke `verification.notice`. Login tetap redirect ke intended / `admin.dashboard` / `profile.show`.
- Menambahkan view wrapper `resources/views/react/login.blade.php`, `register.blade.php`, `verify-email.blade.php` dan loader `login`, `register`, `verify-email` di `resources/react/app.jsx`.
- Menambahkan halaman `resources/react/pages/LoginPage.jsx`, `RegisterPage.jsx`, dan `EmailVerificationPage.jsx` dengan field yang sama seperti versi Blade.
- Menambahkan tautan "Buka versi React" di halaman Blade lama ketiganya.
- Menambahkan test di `tests/Feature/ReactAuthPagesTest.php` untuk render, validasi, login sukses/gagal, registrasi, penolakan role admin, verifikasi email, dan kirim ulang tautan.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback.
- Middleware `guest`/`auth`, throttle, aturan validasi, pesan error, dan alur login/verifikasi Laravel tidak berubah.
- Halaman React lain (profil, dasbor, admin) belum disentuh.
