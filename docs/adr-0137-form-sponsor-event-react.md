# ADR 0137: Form Sponsor Event React

## Status
Diterima.

## Konteks
Form sponsor event masih hanya tersedia sebagai Blade (`/sponsor/event`), sementara pemilik ingin melanjutkan pemindahan halaman publik ke React secara bertahap. Tugas berikutnya dalam rencana kerja adalah konversi form sponsor event ke React di `/react/sponsor/event`. Proses pengajuan tetap harus memakai validasi, unggahan logo, penyimpanan, dan notifikasi Laravel yang sudah berjalan melalui `SponsorEventRequest` dan `SponsorController@eventStore`.

## Keputusan
- Menambahkan halaman React `/react/sponsor/event` dengan wrapper Blade `resources/views/react/sponsor-event.blade.php` dan halaman React `resources/react/pages/SponsorEventPage.jsx`.
- Menambahkan loader di `resources/react/app.jsx` untuk kunci `sponsor-event`.
- Menambahkan route `react.sponsor.event` (GET) dan `react.sponsor.event.store` (POST) di `routes/web.php`; POST menggunakan `eventStore` yang sama dengan Blade, sehingga validasi, unggahan logo, penyimpanan, dan notifikasi tidak diubah.
- Menambahkan method `reactEventForm` di `SponsorController` yang menyediakan props (paket, daftar event, input lama, error validasi, status, sponsor utama, user, CSRF, dan rute) untuk halaman React.
- Memodifikasi `eventStore` untuk mengarahkan redirect kembali ke halaman React bila request berasal dari route `react.sponsor.event.store`, membawa query `event` agar pilihan event tetap terisi.
- Menambahkan test di `tests/Feature/SponsorTest.php` untuk membuka halaman React, menyimpan pengajuan, serta mengembalikan input lama dan error validasi.
- Memakai ulang kelas dan gaya form sponsor yang sudah ada (`SiteChrome`, `sponsor-form-page`, `sponsor-package-field`, dll.).

## Konsekuensi
- Halaman Blade dan alur POST lamanya tetap tersedia sebagai fallback.
- Redirect dari `eventStore` sekarang sensistif terhadap route yang dipanggil (React atau Blade), tetapi perilaku penyimpanan dan notifikasi tetap sama.
- Perubahan diverifikasi lokal; deploy ke server tidak dilakukan pada tugas ini karena SSH hosting masih tidak tersedia.
