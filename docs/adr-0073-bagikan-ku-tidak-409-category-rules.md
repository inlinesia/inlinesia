# ADR 0073: Tombol "Bagikan KU otomatis" tidak lagi 409 saat category_rules kosong

## Status
Diterima.

## Konteks
Menekan **Bagikan KU otomatis** (`POST events.registrations.categories.assign`,
`EventRegistrationManagementController::assignCategories`) menghasilkan
`409 Conflict` dengan halaman generic "Oops! ...". Penyebab:
- `abort_if(empty($event->category_rules), 409, 'Pengelola kejuaraan belum
  mengatur kategori peserta.')` — event yang hanya punya nama kategori
  (`categories`) tetapi `category_rules` **null/kosong** (mis. event id 6 di
  server) tetap ditampilkan tombolnya, lalu gagal; pesan `abort(409, ...)`
  tidak terlihat karena halaman error generic; dan
- `AssignRegistrationCategories::scan` `foreach ($event->category_rules ...)`
  pada `null`, serta `ResolveEventRegistrationCategory` `collect(null)`.
Aplikasi sendiri punya fallback `category_rules ?: categories->map(name)` di
`Event::racesForCategory`, tapi tidak dipakai di jalur ini. Akibatnya tombol
gagal total alih-alih memberi tahu bahwa aturan kategori belum diatur.
Konteks sebelumnya: peserta simulasi (ADR-0072) dibuat di event tanpa
`category_rules`, menambah skenario ini.

## Keputusan
- Hapus `abort_if(empty($event->category_rules), 409, ...)`. `409` **masih**
  dipakai hanya bila event bukan `approved`, dan `403` bila bukan pengelola.
- `AssignRegistrationCategories::scan`: `foreach ($event->category_rules ?? []
  ...)`; ordering distribusi `?? []`.
- `ResolveEventRegistrationCategory::eligibleCategories`: `collect($event
  ->category_rules ?? [])`; `in_array($gender, $rule['genders'] ?? [], true)`.
- `assignCategories`: bila `category_rules` kosong, **tidak error**; redirect
  dengan `status` + `category_summary` (`no_match`/`unassigned` menghitung)
  + catatan bahwa pengelola belum mengatur aturan kategori & perlu "Atur
  kategori" agar pembagian otomatis bisa mencocokkan. **Tidak ada perubahan
  data** pada kasus ini (tidak ada `matchingCategory`).
- Tidak mengubah `Event`, migration, atau area kode lain. Test baru
  `test_assign_categories_does_not_fail_409_when_category_rules_are_empty`.
- K9: pull → Pint + tes → add → commit → push (+ auto-deploy).

## Konsekuensi
- Symptom Oops/409 hilang untuk `category_rules` kosong. Pada event tanpa
  aturan kategori, **pembagian otomatis memang tidak bisa mencocokkan**
  (`no_match`); kategori yang sudah ada pada pendaftaran **tidak dihapus**;
  pengelola tetap perlu mengatur `category_rules` (halaman Atur kategori)
  untuk pencocokan umur/kelamin/mata lomba. Hanya `event approved` + `canManage`
  yang diubah; 409 event-tidak-approved dan 403 dipertahankan.
