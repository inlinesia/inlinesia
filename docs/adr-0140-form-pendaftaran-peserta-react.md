# ADR 0140: Form Pendaftaran Peserta React

## Status
Diterima.

## Konteks
Rencana kerja React Inlinesia mencatat halaman publik berikutnya setelah form edit klub adalah form pendaftaran peserta (`/direktori/daftar-atlet`). Versi Blade sudah ada: mendukung NIK 16 digit untuk WNI (gate `nik.lookup` mengisi wilayah, jenis kelamin, dan tanggal lahir) serta nomor paspor + negara asal untuk WNA, dengan validasi identitas di `RegistrationIdentity`.

## Keputusan
- Menambahkan route `react.directory.athletes.create` (GET) dan `react.directory.athletes.store` (POST, throttle `6,1`) di dalam grup middleware `['auth', 'event-access']` pada `routes/web.php`.
- Menambahkan method `reactCreateAthlete` di `DirectoryController.php` yang mengirim props minimal: `clubs` (id + nama saja), `oldInput`, `errors`, `validationErrors`, `user`, `routes` (termasuk `store` dan `nikLookup`), `csrfToken`, `logoUrl`, dan `today`.
- `storeAthlete` tetap menjadi satu-satunya penanganan penyimpanan; redirect ke `react.directory.index` bila dipanggil dari route React, atau `directory.index` untuk versi Blade. Validasi dan duplikat identitas tidak berubah.
- Menambahkan view wrapper `resources/views/react/directory-athlete.blade.php` dan loader `directory-athlete` di `resources/react/app.jsx`.
- Menambahkan halaman `resources/react/pages/DirectoryAthletePage.jsx` dengan field yang sama seperti versi Blade: kewarganegaraan, NIK/paspor, negara asal (kondisional), nama, jenis kelamin, tanggal lahir, alamat, WhatsApp, wali, klub.
- Perilaku autofill NIK dipindahkan ke React: panggilan `POST nik.lookup` dengan header CSRF saat field NIK lengkap di-blur, pengisian gender/tanggal lahir/wilayah, penguncian gender & tanggal lahir (dibuka kembali saat dikirim), umpan balik `nik-feedback`, dan reset identitas saat NIK berubah atau beralih ke warga negara lain.
- Mengarahkan tautan "Daftarkan peserta" di direktori React ke route React, dan menambahkan tautan "Buka versi React" di form Blade lama.
- Menambahkan test di `tests/Feature/DirectoryTest.php` untuk akses tamu, render props, pengisian awal pengguna, simpan atlet, mode paspor + validasi negara asal, dan tautan direktori.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback.
- Alur identitas (NIK vs paspor) dan pesan error Laravel tidak berubah; endpoint `nik.lookup` masih memerlukan akun dan throttle 30/menit.
- Halaman React lain (form pendaftaran lomba, akun, dasbor, admin) belum disentuh.
