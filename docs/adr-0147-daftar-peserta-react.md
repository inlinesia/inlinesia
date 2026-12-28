# ADR 0147: Daftar Peserta Event React

## Status
Diterima.

## Konteks
Setelah ringkasan atur KU React (ADR 0146), rencana kerja React Inlinesia memuat halaman pengelolaan event berikutnya: **daftar peserta** (`/kejuaraan/{event}/atlet`, `events.registrations.index`), versi Blade 710 baris. Halaman ini punya dua mode: pengelola (kolom pribadi + pembayaran + peninjauan perubahan/pembatalan + konfirmasi bayar + cetak/PDF) dan roster publik (hanya jika daftar dirilis; tanpa kontak/identitas/pembayaran). Filter, sortir, pengelompokan KU, dan paginasi (50/halaman) ditangani `EventRegistrationManagementController::index()`.

## Keputusan
- Menambahkan route `react.events.registrations.index` (`GET /react/kejuaraan/{event}/atlet`) di grup middleware `['auth', 'event-access']`.
- Memisahkan logika data `index()` menjadi method private `rosterData()` yang dipakai bersama oleh `index()` (Blade) dan `reactIndex()` (React), termasuk `canManage()` dan aturan "belum dirilis" (halaman notice).
- `reactIndex()` mengirim props: event, `canManage`, filter/sort/`filterOptions`, `raceColumns`, `groupByCategory`, `total`, `pagination`, daftar peserta (data pribadi hanya untuk pengelola; untuk roster publik `identity`, `email`, `address`, `whatsapp`, data pembayaran/biaya dikosongkan), opsi publikasi (`participants_published`), URL export PDF, URL form review (perubahan/pembatalan/pembayaran), dan route.
- Halaman `resources/react/pages/ParticipantsPage.jsx` menampilkan filter GET (ke URL Blade `events.registrations.index`), tabel peserta (mode pengelola & publik), form ringan POST + CSRF yang memang sudah POST biasa (rilis daftar, setujui/tolak perubahan, setujui/tolak pembatalan, konfirmasi pembayaran), dan paginasi.
- Aksi berat yang bergantung pada modal/AJAX (dialog ubah peserta, dialog cetak A4, centang kolom PDF, toggle KU cetak) **tidak** diduplikasi: tombol "Edit data" dan "Buka tampilan lengkap (Blade)" menautkan ke halaman Blade.
- Halaman `ParticipantsNoticePage.jsx` untuk state daftar belum dirilis.
- Menambahkan tautan "Buka versi React" di halaman Blade lama.
- Menambahkan test di `tests/Feature/ReactParticipantsTest.php`: pemilik melihat data lengkap, roster publik menyembunyikan data pribadi, state belum dirilis, dan filter/sortir.

## Konsekuensi
- Halaman Blade lama tetap menjadi fallback dan satu-satunya tempat untuk modal ubah peserta, dialog cetak, dan centang kolom PDF.
- Middleware, otorisasi `isManagedBy`/`canManage`, aturan privasi roster publik, filter/sortir, dan paginasi tidak berubah.
- Halaman pengelolaan event lain (keuangan, hari lomba/bagan, ajukan/ubah event) dan halaman admin belum dikonversi.
