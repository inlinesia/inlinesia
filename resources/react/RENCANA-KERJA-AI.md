# Rencana Kerja AI: Halaman React Inlinesia

Dokumen ini adalah catatan handoff yang terus diperbarui. AI berikutnya harus membaca bagian status dan pekerjaan berikutnya sebelum mengubah kode. Centang tugas hanya setelah implementasi dan verifikasi terkait selesai; status deploy dicatat terpisah dari status kode.

## Pola yang sudah digunakan

- Sumber halaman React ada di `resources/react/`, sejajar dengan `resources/views/`.
- Laravel tetap menangani route, autentikasi, validasi, otorisasi, dan penyimpanan data.
- Halaman React biasanya ditambahkan sebagai route `/react/...`, wrapper Blade di `resources/views/react/`, loader di `resources/react/app.jsx`, serta tautan dari halaman Blade lama.
- Pertahankan halaman Blade lama sebagai fallback. Jangan mengganti atau menghapusnya kecuali diminta.
- Kirim hanya props yang diperlukan ke React. Jangan membuka data pribadi atau melemahkan aturan akses yang sudah ada.
- Kerjakan satu halaman atau alur kecil pada satu waktu. Periksa controller, view, gaya, dan test yang sudah ada sebelum mengubahnya.

## Sudah selesai — implementasi kode

- [x] Beranda React — `/react/beranda`; sumber di `resources/react/pages/HomePage.jsx`.
- [x] Daftar kejuaraan React — `/react/kejuaraan`; sumber di `resources/react/pages/EventListingPage.jsx`.
- [x] Direktori klub dan peserta React — `/react/direktori`; sumber di `resources/react/pages/DirectoryPage.jsx`. Privasi daftar peserta dan NIK tetap mengikuti aturan Laravel.
- [x] Histori juara React — `/react/juara`; sumber di `resources/react/pages/ChampionHistoryPage.jsx`.
- [x] Pemulihan cache histori juara dengan tipe tidak valid; sumber di `app/Services/ChampionHistory.php`.
- [x] Lisensi React — `/react/lisensi`; sumber di `resources/react/pages/LicensePage.jsx`. Harga dan ketentuan tetap sama dengan versi Blade.
- [x] Form sponsor website React — `/react/sponsor/web`; validasi, upload, penyimpanan, notifikasi, dan estimasi tetap memakai kontrak Laravel yang ada.

## Wajib ditangani sebelum halaman React berikutnya — deploy

- [ ] Pulihkan akses SSH dan resource hosting, lalu sinkronkan server ke branch `master` yang terbaru, termasuk perbaikan cache dari `aa3df82` dan halaman Lisensi React.
- [ ] Pastikan manifest Vite server memiliki entry `resources/react/app.jsx` dan chunk `ChampionHistoryPage`.
- [ ] Periksa `/react/juara` dan halaman React lain di `https://inlinesia.kilatschool.my.id`; jangan tandai deploy selesai kecuali respons HTTP berhasil dan React tampil.
- [ ] Jangan mengulang `npm run build` di hosting sebelum batas proses/resource server pulih. Percobaan sebelumnya berlangsung lama, memunculkan `fork: Resource temporarily unavailable`, lalu SSH ter-reset.

**Status deploy terakhir yang diketahui:** commit `f1647b6` sempat dilaporkan selesai oleh hook deploy, tetapi pemeriksaan live menemukan error Vite manifest dan cache histori tidak valid. Perbaikan cache ada di commit `aa3df82` pada GitHub; push ke server setelahnya gagal karena SSH `Connection reset by peer`. Dokumen handoff ini kemudian masuk ke branch GitHub `master`; jangan menganggap commit dokumentasi ini sebagai bukti deploy aplikasi. Pemeriksaan ulang pada 2026-12-28 pukul 08:38 WIB: beranda memberi HTTP 200, `/react/juara` dan `/react/kejuaraan` memberi HTTP 500, dan koneksi SSH masih di-reset. Lisensi dan form sponsor website React sudah lulus test serta build lokal, tetapi belum diverifikasi di server. Periksa ulang status saat melanjutkan karena kondisi server dapat berubah.

## Urutan pekerjaan setelah deploy pulih

### Halaman publik

- [x] Lisensi — `/lisensi` dan `/react/lisensi`.
- [x] Form sponsor website — `/sponsor/web` dan `/react/sponsor/web`.
- [x] Form sponsor event — `/sponsor/event` (React di `/react/sponsor/event`, sumber di `resources/react/pages/SponsorEventPage.jsx`). Route GET/POST sudah ada di Blade; ditambahkan `react.sponsor.event` dan `react.sponsor.event.store` di `routes/web.php`, method `reactEventForm` di `SponsorController.php`, view Blade `resources/views/react/sponsor-event.blade.php`, loader di `resources/react/app.jsx`, serta test di `tests/Feature/SponsorTest.php`.
- [x] Form pendaftaran klub — `/direktori/daftar-klub` (React di `/react/direktori/daftar-klub`, sumber di `resources/react/pages/DirectoryClubPage.jsx`). Ditambahkan route `react.directory.clubs.create` dan `react.directory.clubs.store`, method `reactCreateClub` di `DirectoryController.php`, view `resources/views/react/directory-club.blade.php`, loader `directory-club` di `resources/react/app.jsx`, tautan dari form Blade lama, dan test di `tests/Feature/DirectoryTest.php`.
- [x] Form edit klub — `/direktori/klub/{club}/ubah` (React di `/react/direktori/klub/{club}/ubah`, sumber di `resources/react/pages/DirectoryClubEditPage.jsx`). Ditambahkan route `react.directory.clubs.edit` dan `react.directory.clubs.update` (middleware auth + event-access), method `reactEditClub` di `DirectoryController.php` dengan cek `isManagedBy`, redirect `updateClub` mengikuti route asal, view `resources/views/react/directory-club-edit.blade.php`, loader `directory-club-edit`, tautan "Buka versi React", serta test di `tests/Feature/DirectoryTest.php`.
- [x] Form pendaftaran peserta — `/direktori/daftar-atlet` (React di `/react/direktori/daftar-atlet`, sumber di `resources/react/pages/DirectoryAthletePage.jsx`). Ditambahkan route `react.directory.athletes.create` dan `react.directory.athletes.store` (middleware auth + event-access, throttle `6,1`), method `reactCreateAthlete` di `DirectoryController.php`, view `resources/views/react/directory-athlete.blade.php`, loader `directory-athlete`, tautan "Buka versi React", autofill NIK + mode paspor di sisi React, serta test di `tests/Feature/DirectoryTest.php`.
- [x] Form pendaftaran lomba — `/lomba/{event}/daftar` (React di `/react/lomba/{event}/daftar`, sumber di `resources/react/pages/EventRegistrationPage.jsx`). Ditambahkan route `react.events.registration.create` dan `react.events.registration.store` (middleware auth + event-access), method `reactCreate` di `EventRegistrationController.php`, view `resources/views/react/event-registration.blade.php`, loader `event-registration`, tombol "Buka versi React", pratinjau KU + tarif + status kuota di React, autofill NIK, serta test di `tests/Feature/ReactEventRegistrationTest.php`. Tombol "Daftar lomba" di daftar kejuaraan React kini mengarah ke form React.

### Alur akun dan dashboard

- [x] Masuk, daftar akun, dan verifikasi email — `/masuk`, `/daftar`, `/email/verify` (React di `/react/masuk`, `/react/daftar`, `/react/email/verify`; sumber `LoginPage.jsx`, `RegisterPage.jsx`, `EmailVerificationPage.jsx`). Ditambahkan route React di grup `guest`/`auth`, method `reactCreate`/`reactNotice` di controller Auth, view `resources/views/react/`, loader `login`/`register`/`verify-email`, tautan "Buka versi React", redirect registrasi React ke `react.verification.notice`, serta test di `tests/Feature/ReactAuthPagesTest.php`.
- [x] Profil akun — `/profil` (React di `/react/profil`, sumber `resources/react/pages/ProfilePage.jsx`). Ditambahkan route `react.profile.show` dan `react.profile.update` di grup `auth`, method `reactShow` di `ProfileController.php`, redirect `update` mengikuti route asal, view `resources/views/react/profile.blade.php`, loader `profile`, tautan "Buka versi React", serta test di `tests/Feature/ReactProfilePageTest.php`.
- [ ] Dasbor peserta dan halaman pengelolaan event — evaluasi cakupan route sebelum memulai; pertahankan middleware, policy, dan otorisasi yang ada.
  - [x] Dasbor peserta React (tampilan data) — `/react/dasbor-peserta`, sumber `resources/react/pages/GuestDashboardPage.jsx`. Props read-only dari `GuestDashboardController::react`; aksi berat (ubah biodata/mata lomba, pembatalan, transfer kepemilikan, dsb.) tetap memakai halaman/alur Laravel yang ada dan ditautkan dari halaman React. Test di `tests/Feature/ReactGuestDashboardTest.php`.
  - [x] Urutan lomba React — `/react/kejuaraan/{event}/urutan-lomba`, sumber `resources/react/pages/RaceOrderPage.jsx`. Method `EventRaceOrderController::reactShow` memakai ulang logika `show()` (jadwal + bagian yang sudah dirilis). Test di `tests/Feature/ReactRaceOrderTest.php`.
  - [x] Ringkasan Atur KU & Kategori React — `/react/dasbor-peserta/kejuaraan/{event}/kategori`, sumber `resources/react/pages/EventCategoriesPage.jsx`. Tampilan ringkas (baca saja) dari aturan KU + status kuota + ringkasan harga; perubahan tetap lewat form Blade `owner.events.categories.edit` dan ditautkan dengan tombol "Ubah aturan KU". Test di `tests/Feature/ReactEventCategoriesTest.php`.
  - [x] Daftar peserta React — `/react/kejuaraan/{event}/atlet`, sumber `resources/react/pages/ParticipantsPage.jsx` dan `ParticipantsNoticePage.jsx`. Data/filter/sort/paginasi sama dengan Blade via `rosterData()`; aksi kelola ringan (rilis daftar, review perubahan/pembatalan, konfirmasi pembayaran) memakai form POST + CSRF yang sama; edit data tetap lewat Blade. Data pribadi disembunyikan untuk roster publik (kecuali pengelola). Test di `tests/Feature/ReactParticipantsTest.php`.
  - [x] Keuangan event React — `/react/dasbor-peserta/kejuaraan/{event}/keuangan`, sumber `resources/react/pages/EventFinancePage.jsx`. Ringkasan, grafik 6 bulan, rincian pengeluaran, form catat pemasukan/pengeluaran, riwayat entri peserta, dan riwayat catatan (ubah via `<details>` + hapus) — semua memakai endpoint Laravel yang sama. Test di `tests/Feature/ReactEventFinanceTest.php`.
  - [x] Form ajukan/ubah event React — `/react/ajukan-event` dan `/react/ajukan-event/{event}`, sumber `resources/react/pages/EventApplicationPage.jsx`. Mode ajukan & sunting, paket event (iklan/berbayar) dengan toggle field, preset picker (pilihan cepat + isian manual), semua field sama dengan Blade; validasi & penyimpanan tetap lewat `EventDetailsRequest`/`store()`/`update()`. Test di `tests/Feature/ReactEventApplicationTest.php`.
  - [x] Hari lomba React — `/react/dasbor-peserta/kejuaraan/{event}/perlombaan/hari`, sumber `resources/react/pages/EventRaceDayPage.jsx`. Data (tab KU/mata lomba, ringkasan format, grup, babak, papan hasil) dipakai bersama lewat `dayData()`; form siapkan grup, simpan hasil babak (dengan tombol cepat Menang/Tidak muncul/DNF/DSQ/Ulangi/Tunda), tunda atlet, dan susun tahap memakai endpoint Laravel yang sama. Test di `tests/Feature/ReactRaceDayTest.php`.
  - [x] Bagan turnamen React — `/react/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan`, sumber `resources/react/pages/EventRaceBracketPage.jsx`. Tampilan bagan baca saja (tab KU & mata lomba, pengaturan babak, kolom penyisihan → final berisi heat & slot atlet, podium juara) memakai data bersama `bracketData()`; pengaturan babak, rilis bagan, dan eksekusi heat tetap lewat halaman Blade dan ditautkan dengan tombol "Buka tampilan lengkap (Blade)". Test di `tests/Feature/ReactRaceBracketTest.php`.
  - [ ] Sisa endpoint kecil `events.registrations.*` — belum dikonversi.

### Admin

- [ ] Halaman admin — inventarisasi dan sepakati cakupan dengan pemilik sebelum konversi. Jangan mengubah halaman admin atau alur transaksi massal sebagai bagian otomatis dari konversi halaman publik.

## Checklist setiap tugas

- [ ] Baca aturan proyek yang cocok di `.ai/rules/` dan periksa pola kode yang sudah ada.
- [ ] Pertahankan kontrak Laravel: route bernama, validasi, pesan error, autentikasi, otorisasi, dan CSRF.
- [ ] Tambah/perbarui test untuk perilaku yang berubah; jalankan test terdampak.
- [ ] Jalankan `vendor/bin/pint --dirty --format agent` bila file PHP berubah.
- [ ] Jalankan `npm run build` untuk perubahan React.
- [ ] Periksa diff dan pastikan file tak terkait tidak ikut.
- [ ] Perbarui checklist/status di dokumen ini, sertakan commit terbaru dan hasil deploy yang benar-benar diverifikasi.
