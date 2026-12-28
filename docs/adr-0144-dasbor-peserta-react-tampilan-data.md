# ADR 0144: Dasbor Peserta React (Tampilan Data)

## Status
Diterima.

## Konteks
Rencana kerja React Inlinesia mencatat dasbor peserta dan halaman pengelolaan event memerlukan evaluasi cakupan lebih dulu. Versi Blade (`resources/views/verified/dashboard.blade.php`, ~464 baris) berisi banyak form aksi berat: modal ubah peserta (partial `verified.events.participants.ubah`), dialog ajukan pembatalan, toggle pendaftaran, transfer kepemilikan event (admin), hapus event, ubah mata lomba via AJAX (`data-race-toggle`), tombol konfirmasi WhatsApp, dan tautan bagan turnamen. Halaman ini juga dilindungi middleware `auth` + `event-access`. Hampir seluruhnya bergantung pada skrip `resources/js/app.js` (modal, toggle checkbox, konfirmasi).

## Keputusan
- Menambahkan route `react.guest.dashboard` (`GET /react/dasbor-peserta`) di grup middleware `['auth', 'event-access']` pada `routes/web.php`.
- Menambahkan method `GuestDashboardController::react()` yang memakai ulang data `__invoke()` (registrasi milik pengguna, event tersedia, event milik pengguna/admin, pengajuan, notifikasi keputusan, sponsor event, gelombang tarif berjalan) dan mengirim props JSON minimal ke view React.
- Halaman React `resources/react/pages/GuestDashboardPage.jsx` merender tampilan data: notifikasi keputusan, status pengajuan, daftar event milik pengguna (termasuk tombol aksi yang memang aman berupa form POST/PATCH/DELETE biasa dengan CSRF: toggle pendaftaran, hapus event, dan tautan ke halaman lain), tabel pendaftaran saya, serta daftar event tersedia.
- Aksi berat yang bergantung pada modal/AJAX di Blade **tidak** diduplikasi di React. Halaman React menautkan pengguna ke "Buka tampilan lengkap" (`guest.dashboard`) untuk mengubah biodata/mata lomba atau mengajukan pembatalan.
- Data pribadi tetap mengikuti aturan Blade: NIK disamarkan dengan `maskedIdentity()`, dan hanya pendaftaran milik pengguna yang diambil.
- Otorisasi untuk event admin (`isAdmin`) tetap: admin melihat semua event sedangkan pengguna lain hanya event yang ia ajukan.
- Menambahkan tautan "Buka versi React" di header Blade lama.
- Menambahkan test di `tests/Feature/ReactGuestDashboardTest.php`: butuh login, middleware verifikasi email, hanya data milik sendiri, aksi milik pengelola, dan tautan ke aksi laravel.

## Konsekuensi
- Halaman Blade lama tetap menjadi fallback dan tetap menjadi satu-satunya tempat untuk modal ubah peserta/pembatalan/AJAX mata lomba.
- Middleware, policy, otorisasi, dan sanitasi data tidak berubah.
- Halaman pengelolaan event lanjutan (`events.registrations.index`, `owner.events.categories.*`, `owner.events.finance.*`, `owner.events.race.*`, `events.race.order`, halaman ajukan/ubah event) dan halaman admin belum dikonversi dan menunggu keputusan cakupan.
