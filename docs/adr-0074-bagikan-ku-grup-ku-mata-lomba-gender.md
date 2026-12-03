# ADR 0074: Bagikan KU otomatis mengelompokkan KU + mata lomba + gender (campuran antar gender)

## Status
Diterima.

## Konteks
"Bagikan KU otomatis" (`events.registrations.categories.assign` →
`AssignRegistrationCategories::scan`) hanya menandai kolom `category` +
menghitung `distribution` per KU, padahal langkah **memisah kategori** dalam
alur lengkap (**memunculkan semua peserta → memisah kategori → menentukan
babak → menentukan pemenang atau semi → pemenang → cetak sertifikat**)
mengharuskan peserta dikelompokkan per **KU + mata lomba + gender** sebagai
calon lawan. `ResolveEventRegistrationCategory::matchingCategory` memilih satu
KU per peserta memakai `genders`, tetapi tidak menghasilkan grup. Aplikasi
sudah punya konsep **"campuran"** = `category_rules[].gender_group === 'mixed'`
(`Event::categoryRule`, `Event::categoryQuotaScope`: *"campuran berarti putra
dan putri boleh saling bertanding, bukan berarti kuotanya digabung"*; lihat
juga `EventCategoryRaceSetting::opponent_scope`). ADR-0073 baru membuat
`category_rules` kosong tidak 409. Langkah memisah babak/lawan
(`RaceHeatBuilder::buildHeats`, `events.race.*`) & pemenang
(`RaceStandings`/`ChampionHistory`) & cetak sertifikat
(`admin.certificates.*`, ADR-0071) tetap terpisah; ini hanya memperbaiki
**memisah kategori**.

## Keputusan
- `AssignRegistrationCategories::scan` menambahkan `groups` di `summary`
  (tanpa mengubah `assigned`/`unchanged`/`distribution`, assignment `category`,
  fee reconcile, null-safe `category_rules ?? []`, tidak 409):
  - satu grup = **`category` + `race` + `gender` sama**; setiap mata lomba
    peserta membuat grup; nama peserta terurut; `names` = calon lawan;
    `count`; `campuran` bool; grup terurut `category/race/gender`.
  - diproses untuk peserta yang cocok (`matchingCategory`) baik `assigned`
    maupun `unchanged`, **bukan** `awaiting_payment`/`incomplete`/`no_match`.
  - **campuran:** `gender_group === 'mixed'` ATAU nama kategori mengandung
    `campuran`/`mixed` (case-insensitive) → `gender = null`, **gender tidak
    memisah** (boleh lawan antar gender); selain itu `gender = 'male'/'female'`
    memisah.
- `preview()` ikut mengembalikan `groups`.
- `assignCategories` mempass `category_summary` (berisi `groups`).
- View `resources/views/verified/events/participants/index.blade.php` menampilkan
  details "grup lawan (KU + mata lomba + gender)" dari `summary['groups']`
  (campuran/putra/putri); kartu diberi catatan tempat perbaikan. Bagian yang
  perlu diperbaiki: `app/Services/AssignRegistrationCategories.php`.
- Test baru `test_assign_categories_groups_participants_by_ku_race_and_gender`
  & `test_assign_categories_campuran_allows_opponents_across_gender`.
- Tidak mengubah `RaceHeatBuilder`, `ResolveEventRegistrationCategory`,
  `Event`, migration, atau area lain. K9.

## Konsekuensi
- `category_summary` punya key `groups` tambahan (backward compatible).
- Kebenaran pencocokan tetap dari `matchingCategory`/`genders`/umur; `groups`
  hanya pengelompokan output. **Campuran** = `gender_group=mixed` atau nama
  `Campuran`; `opponent_scope` (club) `mixed` TIDAK sama dengan gender
  campuran. Memisah babak nanti tetap di `RaceHeatBuilder`.
- Catatan `gender_group='mixed'` di aplikasi == kategori campuran; test
  non-campuran memakai `gender_group` selain `mixed`.
