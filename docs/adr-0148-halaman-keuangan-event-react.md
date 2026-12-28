# ADR 0148: Halaman Keuangan Event React

## Status
Diterima.

## Konteks
Setelah daftar peserta React (ADR 0147), rencana kerja React Inlinesia memuat halaman pengelolaan event berikutnya: **keuangan event** (`/dasbor-peserta/kejuaraan/{event}/keuangan`, `owner.events.finance.index`), versi Blade 300 baris. Isinya: 4 kartu ringkasan (pemasukan pendaftaran, pemasukan lain, pengeluaran, saldo), grafik batang 6 bulan (`monthlySeries()`), rincian pengeluaran per kategori, form tambah catatan manual (POST), riwayat entri pembayaran/refund peserta, dan riwayat catatan manual dengan form ubah (PATCH via `<details>`) dan hapus (DELETE). Semua form adalah POST biasa dengan CSRF — tidak ada modal/AJAX. Otorisasi di `authorizeManager()` (admin atau pemilik event approved; event iklan 403).

## Keputusan
- Menambahkan route `react.owner.events.finance.index` (`GET /react/dasbor-peserta/kejuaraan/{event}/keuangan`) di grup middleware `['auth', 'event-access']`.
- Memisahkan logika data `index()` ke method private `financeData()` yang dipakai bersama oleh `index()` (Blade) dan `reactIndex()` (React) — angka, grafik, rincian, dan daftar transaksi identik.
- `reactIndex()` mengirim props JSON: event, `summary` (nominal + label rupiah), `chart` (6 bulan), `expenseBreakdown`, `transactions` (termasuk URL update/destroy per transaksi), `registrationEntries`, `categories` (income/expense), `oldInput`, `errors`, `validationErrors`, `statusMessage`, `routes` (termasuk `store`, `bladeIndex`), `csrfToken`, dll.
- Halaman `resources/react/pages/EventFinancePage.jsx` merender seluruh tampilan: kartu ringkasan, grafik batang, rincian pengeluaran, form catat (select kategori berubah otomatis sesuai jenis), riwayat pembayaran peserta, riwayat catatan dengan `<details>` ubah + hapus. Semua form memakai endpoint Laravel yang sama dengan Blade (`store`, `update`, `destroy`) sehingga validasi & otorisasi tetap di `EventFinanceController`.
- Menambahkan view wrapper `resources/views/react/event-finance.blade.php` dan loader `event-finance` di `resources/react/app.jsx`.
- Menambahkan tautan "Buka versi React" di halaman Blade lama.
- Menambahkan test di `tests/Feature/ReactEventFinanceTest.php`: pemilik bisa membuka halaman dengan props benar, non-pemilik 403, dan event iklan 403.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback.
- Semua endpoint uang (create/update/delete transaksi) tidak berubah; perhitungan pemasukan pendaftaran, refund, saldo, dan grafik tetap di server.
- Tidak ada konfirmasi hapus JavaScript di versi React (form langsung DELETE); dialog `data-confirm` tetap ada di versi Blade.
- Halaman pengelolaan event lain (hari lomba/bagan, ajukan/ubah event) dan halaman admin belum dikonversi.
