# Rencana Kerja AI: Halaman React Inlinesia

Dokumen ini adalah catatan handoff yang terus diperbarui. AI berikutnya harus membaca bagian status dan pekerjaan berikutnya sebelum mengubah kode. Centang tugas hanya setelah implementasi dan verifikasi terkait selesai; status deploy dicatat terpisah dari status kode.

## Kebijakan wajib build dan deploy

- Jalankan `npm run build`, Vite, Webpack, dan build frontend lainnya hanya di mesin lokal atau CI terisolasi. Jangan menjalankannya di hosting/server produksi.
- Sebelum push, periksa semua push URL serta `deploy/post-receive` dan pastikan tidak ada perintah build di server. Push dapat langsung memicu hook server.
- Untuk perubahan frontend, build lokal lalu unggah artefak `public/build` ke aplikasi sebelum push. Hook menyalin artefak tersebut ke document root dan tidak membangunnya.
- Jika batas proses hosting penuh atau akses SSH gagal dengan `fork: Resource temporarily unavailable`, hentikan percobaan deployment dan minta penyedia memulihkan proses terlebih dahulu.

## Pola yang sudah digunakan

- Sumber halaman React ada di `resources/react/`, sejajar dengan `resources/views/`.
- Laravel tetap menangani route, autentikasi, validasi, otorisasi, dan penyimpanan data.
- Halaman React biasanya ditambahkan sebagai route `/react/...`, wrapper Blade di `resources/views/react/`, loader di `resources/react/app.jsx`, serta tautan dari halaman Blade lama.
- Pertahankan halaman Blade lama sebagai fallback. Jangan mengganti atau menghapusnya kecuali diminta.
- Kirim hanya props yang diperlukan ke React. Jangan membuka data pribadi atau melemahkan aturan akses yang sudah ada.
- Kerjakan satu halaman atau alur kecil pada satu waktu. Periksa controller, view, gaya, dan test yang sudah ada sebelum mengubahnya.

## Sudah selesai ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â implementasi kode

- [x] Beranda React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/beranda`; sumber di `resources/react/pages/HomePage.jsx`.
- [x] Daftar kejuaraan React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/kejuaraan`; sumber di `resources/react/pages/EventListingPage.jsx`.
- [x] Direktori klub dan peserta React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/direktori`; sumber di `resources/react/pages/DirectoryPage.jsx`. Privasi daftar peserta dan NIK tetap mengikuti aturan Laravel.
- [x] Histori juara React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/juara`; sumber di `resources/react/pages/ChampionHistoryPage.jsx`.
- [x] Pemulihan cache histori juara dengan tipe tidak valid; sumber di `app/Services/ChampionHistory.php`.
- [x] Lisensi React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/lisensi`; sumber di `resources/react/pages/LicensePage.jsx`. Harga dan ketentuan tetap sama dengan versi Blade.
- [x] Form sponsor website React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/sponsor/web`; validasi, upload, penyimpanan, notifikasi, dan estimasi tetap memakai kontrak Laravel yang ada.

## Deploy ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â SELESAI (diverifikasi 30 Desember 2026)

- [x] Akses SSH pulih; server sudah sinkron dengan branch `master` terbaru (`c3d8f8a`).
- [x] Manifest Vite server memiliki entry `resources/react/app.jsx` (27 kemunculan) dan chunk `ChampionHistoryPage` (5 kemunculan). Build dilakukan lokal (`npm run build`) lalu arsip `public/build` di-unggah via `scp` ke hosting, tanpa menjalankan `npm run build` di server.
- [x] Halaman React di `https://inlinesia.kilatschool.my.id` diperiksa langsung: `/`, `/react/beranda`, `/react/juara`, `/react/kejuaraan`, `/react/lisensi`, `/react/sponsor/web`, `/react/masuk`, `/react/dasbor-peserta` semuanya HTTP 200.

**Catatan:** status deploy sebelumnya sempat tertahan oleh error Vite manifest dan SSH reset; kini sudah pulih dengan metode build lokal + upload asset. Hindari `npm run build` langsung di hosting selama batas proses/resource server belum pasti stabil. Pada 2 Januari 2027, lampiran browser pemilik menunjukkan `/masuk` berstatus `503 Service Unavailable`; status halaman lain belum diperiksa ulang dan tidak ada deploy pada tugas lokal ini.

## Urutan pekerjaan setelah deploy pulih

### Halaman publik

- [x] Lisensi ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/lisensi` dan `/react/lisensi`.
- [x] Form sponsor website ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/sponsor/web` dan `/react/sponsor/web`.
- [x] Form sponsor event ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/sponsor/event` (React di `/react/sponsor/event`, sumber di `resources/react/pages/SponsorEventPage.jsx`). Route GET/POST sudah ada di Blade; ditambahkan `react.sponsor.event` dan `react.sponsor.event.store` di `routes/web.php`, method `reactEventForm` di `SponsorController.php`, view Blade `resources/views/react/sponsor-event.blade.php`, loader di `resources/react/app.jsx`, serta test di `tests/Feature/SponsorTest.php`.
- [x] Form pendaftaran klub ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/direktori/daftar-klub` (React di `/react/direktori/daftar-klub`, sumber di `resources/react/pages/DirectoryClubPage.jsx`). Ditambahkan route `react.directory.clubs.create` dan `react.directory.clubs.store`, method `reactCreateClub` di `DirectoryController.php`, view `resources/views/react/directory-club.blade.php`, loader `directory-club` di `resources/react/app.jsx`, tautan dari form Blade lama, dan test di `tests/Feature/DirectoryTest.php`.
- [x] Form edit klub ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/direktori/klub/{club}/ubah` (React di `/react/direktori/klub/{club}/ubah`, sumber di `resources/react/pages/DirectoryClubEditPage.jsx`). Ditambahkan route `react.directory.clubs.edit` dan `react.directory.clubs.update` (middleware auth + event-access), method `reactEditClub` di `DirectoryController.php` dengan cek `isManagedBy`, redirect `updateClub` mengikuti route asal, view `resources/views/react/directory-club-edit.blade.php`, loader `directory-club-edit`, tautan "Buka versi React", serta test di `tests/Feature/DirectoryTest.php`.
- [x] Form pendaftaran peserta ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/direktori/daftar-atlet` (React di `/react/direktori/daftar-atlet`, sumber di `resources/react/pages/DirectoryAthletePage.jsx`). Ditambahkan route `react.directory.athletes.create` dan `react.directory.athletes.store` (middleware auth + event-access, throttle `6,1`), method `reactCreateAthlete` di `DirectoryController.php`, view `resources/views/react/directory-athlete.blade.php`, loader `directory-athlete`, tautan "Buka versi React", autofill NIK + mode paspor di sisi React, serta test di `tests/Feature/DirectoryTest.php`.
- [x] Form pendaftaran lomba ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/lomba/{event}/daftar` (React di `/react/lomba/{event}/daftar`, sumber di `resources/react/pages/EventRegistrationPage.jsx`). Ditambahkan route `react.events.registration.create` dan `react.events.registration.store` (middleware auth + event-access), method `reactCreate` di `EventRegistrationController.php`, view `resources/views/react/event-registration.blade.php`, loader `event-registration`, tombol "Buka versi React", pratinjau KU + tarif + status kuota di React, autofill NIK, serta test di `tests/Feature/ReactEventRegistrationTest.php`. Tombol "Daftar lomba" di daftar kejuaraan React kini mengarah ke form React.

### Alur akun dan dashboard

- [x] Tautan Google Maps pada identitas event: field opsional tersedia di form Blade dan React, disimpan dengan validasi URL, serta tampil sebagai tautan pada kartu event publik dan dashboard. Kode commit `cd8f995` sudah dipush ke GitHub; push ke hosting belum berhasil (`fork: Resource temporarily unavailable`), jadi deploy belum terverifikasi.

- [x] Masuk, daftar akun, dan verifikasi email ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/masuk`, `/daftar`, `/email/verify` (React di `/react/masuk`, `/react/daftar`, `/react/email/verify`; sumber `LoginPage.jsx`, `RegisterPage.jsx`, `EmailVerificationPage.jsx`). Ditambahkan route React di grup `guest`/`auth`, method `reactCreate`/`reactNotice` di controller Auth, view `resources/views/react/`, loader `login`/`register`/`verify-email`, tautan "Buka versi React", redirect registrasi React ke `react.verification.notice`, serta test di `tests/Feature/ReactAuthPagesTest.php`.
- [x] Profil akun ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/profil` (React di `/react/profil`, sumber `resources/react/pages/ProfilePage.jsx`). Ditambahkan route `react.profile.show` dan `react.profile.update` di grup `auth`, method `reactShow` di `ProfileController.php`, redirect `update` mengikuti route asal, view `resources/views/react/profile.blade.php`, loader `profile`, tautan "Buka versi React", serta test di `tests/Feature/ReactProfilePageTest.php`.
- [ ] Dasbor peserta dan halaman pengelolaan event ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â evaluasi cakupan route sebelum memulai; pertahankan middleware, policy, dan otorisasi yang ada.
  - [x] Dasbor peserta React (tampilan data) ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/dasbor-peserta`, sumber `resources/react/pages/GuestDashboardPage.jsx`. Props read-only dari `GuestDashboardController::react`; aksi berat (ubah biodata/mata lomba, pembatalan, transfer kepemilikan, dsb.) tetap memakai halaman/alur Laravel yang ada dan ditautkan dari halaman React. Test di `tests/Feature/ReactGuestDashboardTest.php`.
  - [x] Urutan lomba React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/kejuaraan/{event}/urutan-lomba`, sumber `resources/react/pages/RaceOrderPage.jsx`. Method `EventRaceOrderController::reactShow` memakai ulang logika `show()` (jadwal + bagian yang sudah dirilis). Test di `tests/Feature/ReactRaceOrderTest.php`.
  - [x] Ringkasan Atur KU & Kategori React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/dasbor-peserta/kejuaraan/{event}/kategori`, sumber `resources/react/pages/EventCategoriesPage.jsx`. Tampilan ringkas (baca saja) dari aturan KU + status kuota + ringkasan harga; perubahan tetap lewat form Blade `owner.events.categories.edit` dan ditautkan dengan tombol "Ubah aturan KU". Test di `tests/Feature/ReactEventCategoriesTest.php`.
  - [x] Daftar peserta React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/kejuaraan/{event}/atlet`, sumber `resources/react/pages/ParticipantsPage.jsx` dan `ParticipantsNoticePage.jsx`. Data/filter/sort/paginasi sama dengan Blade via `rosterData()`; aksi kelola ringan (rilis daftar, review perubahan/pembatalan, konfirmasi pembayaran) memakai form POST + CSRF yang sama; edit data tetap lewat Blade. Data pribadi disembunyikan untuk roster publik (kecuali pengelola). Test di `tests/Feature/ReactParticipantsTest.php`.
  - [x] Keuangan event React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/dasbor-peserta/kejuaraan/{event}/keuangan`, sumber `resources/react/pages/EventFinancePage.jsx`. Ringkasan, grafik 6 bulan, rincian pengeluaran, form catat pemasukan/pengeluaran, riwayat entri peserta, dan riwayat catatan (ubah via `<details>` + hapus) ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â semua memakai endpoint Laravel yang sama. Test di `tests/Feature/ReactEventFinanceTest.php`.
  - [x] Form ajukan/ubah event React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/ajukan-event` dan `/react/ajukan-event/{event}`, sumber `resources/react/pages/EventApplicationPage.jsx`. Mode ajukan & sunting, paket event (iklan/berbayar) dengan toggle field, preset picker (pilihan cepat + isian manual), semua field sama dengan Blade; validasi & penyimpanan tetap lewat `EventDetailsRequest`/`store()`/`update()`. Test di `tests/Feature/ReactEventApplicationTest.php`.
  - [x] Hari lomba React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/dasbor-peserta/kejuaraan/{event}/perlombaan/hari`, sumber `resources/react/pages/EventRaceDayPage.jsx`. Data (tab KU/mata lomba, ringkasan format, grup, babak, papan hasil) dipakai bersama lewat `dayData()`; form siapkan grup, simpan hasil babak (dengan tombol cepat Menang/Tidak muncul/DNF/DSQ/Ulangi/Tunda), tunda atlet, dan susun tahap memakai endpoint Laravel yang sama. Test di `tests/Feature/ReactRaceDayTest.php`.
  - [x] Bagan turnamen React ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â `/react/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan`, sumber `resources/react/pages/EventRaceBracketPage.jsx`. Tampilan bagan baca saja (tab KU & mata lomba, pengaturan babak, kolom penyisihan ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ final berisi heat & slot atlet, podium juara) memakai data bersama `bracketData()`; pengaturan babak, rilis bagan, dan eksekusi heat tetap lewat halaman Blade dan ditautkan dengan tombol "Buka tampilan lengkap (Blade)". Test di `tests/Feature/ReactRaceBracketTest.php`.
  - [x] Urutan lomba pada daftar peserta React ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â `ParticipantsPage.jsx` kini memuat kartu `RaceOrderCard` (tombol naik/turun + Simpan) memakai endpoint `events.registrations.race-order.update`; props `raceOrderUrl`, `raceOrder`, dan `paidWithoutCategory` dikirim hanya untuk pengelola. Test di `tests/Feature/ReactParticipantsTest.php`.
  - [x] Sisa endpoint kecil `events.registrations.*` selesai: `ParticipantsPage.jsx` memuat modal **Edit data atlet** (`events.registrations.update`) + tautan **Lihat bukti pembayaran** (`events.registrations.proof`) dan **Urutan lomba** (`events.registrations.race-order.update`); `GuestDashboardPage.jsx` memuat kartu permintaan pembatalan dengan tombol **Hubungi official** (`events.registrations.cancellations.contact`) serta Setujui/Tolak. Test di `ReactParticipantsTest.php` dan `ReactGuestDashboardTest.php`.

### Admin

- [x] Inventarisasi halaman admin selesai (30 Desember 2026) ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â **belum ada kode admin yang diubah**; menunggu keputusan pemilik untuk cakupan konversi. Rincian di bawah.

### Inventarisasi halaman admin (33 route, middleware `auth` + `role:admin`)

| Grup | Route | View Blade | Risiko | Catatan |
| --- | --- | --- | --- | --- |
| Dasbor | `admin.dashboard` | `admin.dashboard` | Rendah | Ringkasan event aktif, atlet, klub, pengajuan menunggu. |
| Pengajuan event | `admin.event-submissions.index/approve/reject` | `admin.event-submissions.index` | Sedang | Persetujuan/penolakan event; memicu notifikasi. |
| Sponsor | `admin.sponsors.index/approve/reject` | `admin.sponsors.index` | Rendah | Moderasi sponsor event & web. |
| Akun | `admin.accounts.index/create/store/edit/update/verification.*` | `admin.accounts.index`, `admin.accounts.form` | Sedang | Manajemen akun & verifikasi email; `resend` punya throttle `6,1`. |
| Pengaturan tema | `admin.settings.theme.edit/update` | `admin.settings.theme` | Rendah | Preferensi tema situs. |
| Kepemilikan event | `admin.events.ownership.update` | (aksi dari dasbor peserta) | Sedang | Transfer kepemilikan event. |
| Sertifikat & Canva | `admin.certificates.*`, `admin.certificates.canva.*`, `admin.certificates.backgrounds.*` | `admin.certificates.index`, `print`, `canva-templates` | Sedang | Cetak/piagam + integrasi OAuth Canva (connect/callback) & upload latar. Callback harus tetap di Laravel. |
| Data massal | `admin.data.backup.*`, `admin.data.restore`, `admin.data.delete.*` | `admin.data.backup`, `delete`, `delete-confirmation` | **Tinggi** | Backup, restore, hapus terpilih, pratinjau penghapusan ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â transaksi massal yang merusak jika salah. **Jangan dikonversi otomatis.** |

- [x] Dasbor admin React â€” `/admin/react` (`AdminDashboardPage.jsx`), mempertahankan sidebar/topbar/tema lewat `react.admin-layout`; `/admin` Blade dipertahankan.
- [x] Pengajuan event React â€” `/admin/pengajuan-event/react` (`AdminEventSubmissionsPage.jsx`), endpoint setujui/tolak tetap Laravel.
- [x] Sponsor React â€” `/admin/sponsor/react` (`AdminSponsorsPage.jsx`), endpoint setujui/tolak tetap Laravel.
- [x] Pengaturan tema React â€” `/admin/pengaturan/tema/react` (`AdminThemePage.jsx`), endpoint `admin.settings.theme.update` tetap Laravel.
- [x] Kelola akun React — `/admin/akun/react`, `/admin/akun/buat/react`, `/admin/akun/{user}/edit/react` (`AdminAccountsPage.jsx` + `AdminAccountFormPage.jsx`). Modal edit akun, filter/sortir, kirim email & verifikasi manual memakai endpoint Laravel yang sama; admin utama tetap terkunci.
- [x] Sertifikat React (langkah 1) — `/admin/sertifikat/react` (`AdminCertificatesPage.jsx`): kartu Canva opsional, pustaka latar, pilih event + peserta, preview sertifikat; cetak/upload latar/template tetap lewat endpoint Laravel, callback Canva tetap di Laravel.
- [x] Kepemilikan event React — form transfer pada kartu event di `/react/dasbor-peserta`, hanya untuk admin dan event yang belum dimiliki atau masih dimiliki admin; pemeriksaan admin, penerima, dan penyimpanan tetap dilakukan Laravel.
- [ ] Data massal (`admin.data.*`) — sengaja tetap di Blade.
- [ ] Data massal (`admin.data.*`) â€” sengaja tetap di Blade.

Rekomendasi berikutnya: sepakati cakupan baru sebelum melanjutkan halaman admin; data massal `admin.data.*` tetap di Blade.

## Status tugas terbaru

- [x] Autocomplete klub/instansi di profil Blade dan React, label peran akun, pembuatan entri baru, serta klaim entri tanpa pemilik oleh pengelola klub.
- [x] Pengelola klub dapat mengunggah/mengganti logo; logo tampil di direktori publik Blade dan React. Tes terkait lulus (37 tes) dan build frontend berhasil.
- Commit implementasi `881aff1` sudah di-push ke `origin/master`; hosting belum diperbarui atau diverifikasi.

## Checklist setiap tugas

- [ ] Baca aturan proyek yang cocok di `.ai/rules/` dan periksa pola kode yang sudah ada.
- [ ] Pertahankan kontrak Laravel: route bernama, validasi, pesan error, autentikasi, otorisasi, dan CSRF.
- [ ] Tambah/perbarui test untuk perilaku yang berubah; jalankan test terdampak.
- [ ] Jalankan `vendor/bin/pint --dirty --format agent` bila file PHP berubah.
- [ ] Jika frontend berubah, jalankan `npm run build` secara lokal dan unggah artefak hasilnya; jangan build di server.
- [ ] Periksa diff dan pastikan file tak terkait tidak ikut.
- [ ] Perbarui checklist/status di dokumen ini, sertakan commit terbaru dan hasil deploy yang benar-benar diverifikasi.
