# ADR 0145: Halaman Urutan Lomba React

## Status
Diterima.

## Konteks
Setelah dasbor peserta React (ADR 0144), rencana kerja React Inlinesia memuat halaman pengelolaan event. Halaman **urutan lomba** (`/kejuaraan/{event}/urutan-lomba`, `events.race.order`) adalah yang paling kecil dan terisolasi: read-only, menampilkan jadwal urutan perlombaan serta susunan grup/babak yang sudah dirilis panitia. Halaman ini bisa dibuka peserta/klub setelah login, dilindungi middleware `auth` + `event-access`.

## Keputusan
- Menambahkan route `react.events.race.order` (`GET /react/kejuaraan/{event}/urutan-lomba`) di grup middleware `['auth', 'event-access']` pada `routes/web.php`.
- Menambahkan method `EventRaceOrderController::reactShow()` yang memakai ulang logika `show()` lewat helper private `buildSections()` (jadwal `RaceDaySchedule::entries()` + bagian yang sudah dirilis + pengurutan grup `arrangedGroups()`), lalu mengirim props JSON: `event`, `schedule`, `sections` (grup, status, heat, entry lane/bib/nama/klub), `statusMessage`, `user`, `routes`, `csrfToken`, `logoUrl`, `mainWebSponsors`.
- Menambahkan view wrapper `resources/views/react/race-order.blade.php` dan loader `race-order` di `resources/react/app.jsx`.
- Menambahkan halaman `resources/react/pages/RaceOrderPage.jsx` dengan tampilan yang sama seperti Blade: catatan format, daftar jadwal urutan, empty state "Belum ada urutan lomba yang dirilis", dan `<details>` per grup (terbuka otomatis bila status `running`).
- Menambahkan tautan "Buka versi React" di halaman Blade lama.
- Menambahkan test di `tests/Feature/ReactRaceOrderTest.php`: butuh login, state belum dirilis kosong, dan props sesudah rilis memuat grup/babak/entry.

## Konsekuensi
- Halaman Blade lama tetap dipertahankan sebagai fallback.
- Halaman hanya tampilan (read-only); tidak ada aksi lomba di halaman ini dan keputusan hasil tetap di halaman hari lomba/bagan.
- Middleware, aturan akses peserta, dan data yang tampil tidak berubah.
- Halaman pengelolaan event lain (daftar peserta, atur KU, keuangan, hari lomba/bagan, ajukan/ubah event) dan halaman admin belum dikonversi.
