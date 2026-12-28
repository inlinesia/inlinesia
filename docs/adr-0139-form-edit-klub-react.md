# ADR 0139: Form Edit Klub React

## Status
Diterima.

## Konteks
Rencana kerja React Inlinesia mencatat halaman publik berikutnya setelah form pendaftaran klub adalah form edit klub (`/direktori/klub/{club}/ubah`). Form versi Blade sudah ada, dibatasi oleh middleware `auth` + `event-access` dan pemeriksaan `isManagedBy()` di `DirectoryController`.

## Keputusan
- Menambahkan route `react.directory.clubs.edit` (GET) dan `react.directory.clubs.update` (PATCH) di dalam grup middleware `['auth', 'event-access']` pada `routes/web.php`.
- Menambahkan method `reactEditClub` di `DirectoryController.php` yang memeriksa `$club->isManagedBy($request->user())` (403 untuk non-pemilik) dan mengirim props minimal: `club` (id, nama), `oldInput`, `errors`, `validationErrors`, `user`, `routes` (termasuk `update` dan `directory`), `csrfToken`, `logoUrl`, serta `mainWebSponsors`.
- `updateClub` tetap menjadi satu-satunya penanganan pembaruan; redirect ke `react.directory.index` bila dipanggil dari route React, atau `directory.index` untuk versi Blade. Aturan validasi (`requireContact: false`) tidak berubah.
- Menambahkan view wrapper `resources/views/react/directory-club-edit.blade.php` dan loader `directory-club-edit` di `resources/react/app.jsx`.
- Menambahkan halaman `resources/react/pages/DirectoryClubEditPage.jsx` dengan field yang sama seperti versi Blade, termasuk hidden `_method: PATCH`.
- Mengarahkan tombol "Ubah data klub" di direktori React (`reactDirectoryProps` → `editUrl`) ke route React, dan menambahkan tautan "Buka versi React" di form Blade lama.
- Menambahkan test di `tests/Feature/DirectoryTest.php` untuk akses 403 non-pemilik, render props, tautan React di halaman Blade dan direktori, serta pembaruan data klub.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback.
- Otorisasi, validasi, dan pesan error Laravel tidak berubah.
- Card direktori React kini mengarah ke form edit React; pengguna yang belum masuk tetap tidak melihat tautan ubah.
- Halaman React lain (form pendaftaran peserta, form lomba, akun, dasbor, admin) belum disentuh.
