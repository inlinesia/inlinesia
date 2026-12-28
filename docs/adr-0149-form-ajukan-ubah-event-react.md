# ADR 0149: Form Ajukan & Ubah Event React

## Status
Diterima.

## Konteks
Setelah halaman keuangan event React (ADR 0148), rencana kerja React Inlinesia memuat form ajukan/ubah event (`/ajukan-event` dan `/ajukan-event/{event}`). Versi Blade (`resources/views/verified/events/pengajuan/form.blade.php`, 239 baris) melayani dua mode: pengajuan baru dan penyuntingan event, dengan paket event (`event_tier`: iklan gratis vs berbayar) yang menyembunyikan/menampilkan bagian field, serta komponen `x-preset-picker` (checkbox pilihan cepat + textarea manual) untuk banyak kolom. Validasi ada di `EventDetailsRequest`; penyimpanan, duplikat, notifikasi admin, dan otorisasi kepemilikan ada di `PublicEventApplicationController`.

## Keputusan
- Menambahkan route React di grup `['auth', 'event-access']`: `react.event-applications.create` (GET), `react.event-applications.store` (POST, throttle `4,1`), `react.event-applications.edit` (GET), `react.event-applications.update` (PUT, throttle `4,1`).
- Menambahkan `PublicEventApplicationController::reactForm()` yang memakai `authorizeOwnership()` yang sama dan mengirim props: `isEditing`, `isAdmin`, `event` (id/nama/status/label status), `tiers`, `presets` (dari `config/event-field-presets`), `oldInput` (semua field termasuk yang per-baris), `errors`, `validationErrors`, `needsEmailVerification`, `today`, `routes` (termasuk `store`, `update`, `verificationResend`, `bladeForm`), `csrfToken`, dll.
- `store()` dan `update()` tetap satu-satunya penanganan penyimpanan — validasi `EventDetailsRequest`, aturan duplikat, notifikasi admin, dan perubahan status dari `rejected` → `pending` tidak berubah.
- Halaman `resources/react/pages/EventApplicationPage.jsx` merender seluruh form: paket event (radio dengan toggle field sesuai tier), identitas event, persyaratan pembatalan, teknis pertandingan, KU & mata lomba, pendaftaran & hadiah, ketentuan & jadwal. Komponen `PresetPicker` lokal meniru perilaku `x-preset-picker` + `resources/js/preset-picker.js` (checkbox menyisipkan baris ke textarea, textarea menandai checkbox).
- Menambahkan view wrapper `resources/views/react/event-application.blade.php` dan loader `event-application` di `resources/react/app.jsx`.
- Menambahkan tautan "Buka versi React" di form Blade lama, dan tautan "Buka tampilan lengkap (Blade)" di halaman React.
- Menambahkan test di `tests/Feature/ReactEventApplicationTest.php`: mode ajukan & sunting, simpan pengajuan pending, update, otorisasi 403, validasi, paket iklan, dan pengalihan akun belum terverifikasi oleh middleware `event-access`.

## Konsekuensi
- Form Blade lama tetap dipertahankan sebagai fallback.
- Kontrak validasi, pesan error, aturan paket iklan/berbayar, dan alur notifikasi admin tidak berubah.
- Perilaku `data-confirm` dan dialog lain tidak relevan di halaman ini.
- Halaman pengelolaan event lain (hari lomba/bagan `owner.events.race.*`, sisa `events.registrations.*`) dan halaman admin belum dikonversi.
