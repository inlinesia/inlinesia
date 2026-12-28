# ADR 0141: Form Pendaftaran Lomba React

## Status
Diterima.

## Konteks
Rencana kerja React Inlinesia mencatat halaman publik berikutnya setelah form pendaftaran peserta adalah form pendaftaran lomba (`/lomba/{event}/daftar`). Versi Blade sudah ada: validasi identitas (NIK/paspor lewat `RegistrationIdentity`), aturan KU otomatis (`ResolveEventRegistrationCategory`), hitungan tarif (`CategoryFeeCalculator`), pratinjau di browser (`resources/js/app.js`), status kuota kategori, dan sponsor event. Halaman ini hanya bisa dibuka akun terverifikasi (middleware `auth` + `event-access`).

## Keputusan
- Menambahkan route `react.events.registration.create` (GET) dan `react.events.registration.store` (POST, throttle `8,1`) di dalam grup middleware `['auth', 'event-access']` pada `routes/web.php`.
- Menambahkan method `reactCreate` di `EventRegistrationController.php` dengan penjagaan yang sama seperti `create()` (status approved, bukan iklan, pendaftaran dibuka, belum lewat tenggat, kategori sudah diatur) dan props: event yang diperlukan untuk form, `categoryRules`, `categoryStatuses`, `eventSponsor`, `oldInput`, `errors`, `validationErrors`, `user`, `routes` (termasuk `store` dan `nikLookup`), `csrfToken`, `logoUrl`, `today`.
- `store()` tetap satu-satunya penanganan penyimpanan dan redirect ke `guest.dashboard` seperti versi Blade; validasi, aturan KU, tarif, dan duplikat identitas tidak berubah.
- Menambahkan view wrapper `resources/views/react/event-registration.blade.php` dan loader `event-registration` di `resources/react/app.jsx`.
- Menambahkan halaman `resources/react/pages/EventRegistrationPage.jsx` dengan field yang sama seperti versi Blade, termasuk autofill NIK (`nik.lookup`), mode paspor, penguncian gender/tanggal lahir, filter mata lomba sesuai kategori, dan pratinjau KU + tarif + status kuota yang meniru `CategoryFeeCalculator`/`PricingWaveResolver` di sisi klien.
- Mengarahkan tombol "Daftar lomba" di daftar kejuaraan React (`EventListingController::reactEventsProps`) ke route React, dan menambahkan tautan "Buka versi React" di form Blade lama.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback.
- Validasi, kategori, tarif, kuota, dan pesan error Laravel tidak berubah; pratinjau di React hanya tampilan dan tetap diverifikasi oleh server saat dikirim.
- Halaman React lain (akun, profil, dasbor, admin) belum disentuh.
