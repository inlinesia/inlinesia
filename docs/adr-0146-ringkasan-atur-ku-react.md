# ADR 0146: Ringkasan Atur KU & Kategori React

## Status
Diterima.

## Konteks
Setelah halaman urutan lomba React (ADR 0145), rencana kerja React Inlinesia memuat halaman pengelolaan event berikutnya. Halaman **Atur KU & Kategori** (`/dasbor-peserta/kejuaraan/{event}/kategori`, `owner.events.categories.edit`) versi Blade berukuran 576 baris dan sepenuhnya dinamis: tabel editor KU, tambah/hapus KU, pemilih metode kelayakan (tanggal lahir, tahun lahir, usia), chip tahun lahir, gelombang tarif, salin gelombang ke semua KU, prompt pasangan gender, serta validasi lintas-kategori di `EventCategoryController`. Seluruh perilaku dinamis itu digerakkan oleh skrip `resources/js/app.js`. Otorisasi ada di `authorizeManager()` (admin atau pemilik event berstatus approved; event iklan ditolak 403).

## Keputusan
- Menambahkan route `react.owner.events.categories.edit` (`GET /react/dasbor-peserta/kejuaraan/{event}/kategori`) di grup middleware `['auth', 'event-access']`.
- Menambahkan `EventCategoryController::reactEdit()` yang memakai otorisasi `authorizeManager()` yang sama dan memakai ulang logika normalisasi aturan lewat method private `preparedRules()` (diekstrak dari `edit()` agar `edit()` dan `reactEdit()` berbagi logika yang sama).
- Halaman React `resources/react/pages/EventCategoriesPage.jsx` hanya **ringkasan (baca saja)**: daftar KU, metode kelayakan, gender, mata lomba, wajib ikut, batas peserta + status kuota, status pendaftaran, dan ringkasan harga/gelombang. Tombol **"Ubah aturan KU"** mengarah ke form Blade `owner.events.categories.edit` untuk perubahan.
- Menambahkan view wrapper `resources/views/react/event-categories.blade.php` dan loader `event-categories` di `resources/react/app.jsx`.
- Menambahkan tautan "Buka versi React" di form Blade lama.
- Menambahkan test di `tests/Feature/ReactEventCategoriesTest.php`: pemilik bisa membuka ringkasan, props benar (kelayakan, kuota, harga, route), dan non-pemilik mendapat 403.

## Konsekuensi
- Form dinamis (tabel editor, gelombang tarif, validasi lintas-kategori) tetap di Blade dan tidak diduplikasi di React — menghindari risiko perilaku tarif yang berbeda dari `CategoryFeeCalculator`.
- Otorisasi, validasi, dan perhitungan ulang harga tidak berubah.
- Halaman pengelolaan event lain (daftar peserta, keuangan, hari lomba/bagan, ajukan/ubah event) dan halaman admin belum dikonversi.
