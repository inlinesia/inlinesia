# ADR 0072: Command artisan simulasi 300 peserta untuk event terdaftar

## Status
Diterima.

## Konteks
Perlu data simulasi: 300 peserta pada event yang sudah terdaftar, nama + email
acak tetapi bisa dipakai login, kata sandi standar, peserta acak di semua
kategori, terbayar lunas, siap hari lomba. Aplikasi punya `EventSimulationSeeder`
tetapi itu membuat event simulasi baru + hanya 8 akun + status beragam. Server
produksi di-deploy dengan `composer --no-dev`, sedangkan **Faker hanya
require-dev**, jadi generator harus berdiri sendiri. Server punya shell
SSH/artisan (`kilat`, app `/home/kilatsch/inlinesia-app`).

## Keputusan
- Command baru `app/Console/Commands/SimulateEventParticipants.php`:
  `php artisan events:simulate-participants {event} {--count=300}
  {--password=12345678} {--email-domain=inlinesia.com}`.
- `{event}` = ID numerik atau nama event yang sudah terdaftar (pencocokan
  exact + `like`); event tidak diubah, tidak dihapus.
- Membuat N akun `role=individual`, `email_verified_at`, `password`
  `Hash::make(...)`, email unik `nama.lengkap@<domain>` (slug nama + `.n` bila
  bentrok + cek `users.email`); **nama acak tanpa Faker** (daftar nama
  bawaan + `array_rand`); tidak memakai `Faker`.
- Membuat N `EventRegistration`: nama acak, NIK 16-digit sah unik (`nik_hash`
  `EventRegistration::identityHash`, tidak tabrakan), kelamin acak, tanggal
  lahir acak, `status=approved`, `payment_status=paid`,
  `payment_channel=simulation`, `confirmed_paid_at`, `fee_total` +
  `fee_breakdown` dari `CategoryFeeCalculator::breakdown`, `races` acak subset
  event, **kategori acak di semua `event->categories`** (tiap kategori minimal
  sekali bila jumlah cukup + sisanya acak + diacak; `category_rules` dipakai
  untuk harga), **BIB unik** via `AssignBibNumber::assign`, `club_name=null`.
- **Terbayar lunas**: `EventRegistrationFinancialEntry` tipe `payment` sebesar
  `fee_total`, `recorded_by=null`; `amountPaid()==fee_total`, `amountDue()==0`.
- Siap hari lomba: `approved` + `paid` + kategori + BIB; `status` event dan
  aturan event **tidak diubah**; `SyncRegistrationToDirectory` tetap berjalan
  normal. Per-peserta `DB::transaction`.
- Tidak ada migration (data seeding, bukan skema); **tidak ada perubahan
  dependensi**; tidak memakai Faker di runtime.
- Test `tests/Feature/SimulateEventParticipantsCommandTest.php`.
- K9: git pull → Pint + tes → add → commit → push (origin + kilat auto-deploy);
  command dijalankan di server via `ssh kilat "cd /home/kilatsch/inlinesia-app
  && php artisan events:simulate-participants <event>"`.

## Konsekuensi
- Menjalankan ulang menambah peserta lagi (email/NIK/BIB dijaga unik), bukan
  membersihkan; untuk bersih perlu penghapusan manual (tidak ada `purge` di
  command ini, tidak menghapus data asli).
- Akun `@<domain>` yang dibuat bersifat login sungguhan di server; peserta
  simulasi terhitung di daftar peserta/race day/keuangan event.
- Sengaja TIDAK diubah: `EventSimulationSeeder` yang ada, area kode lain,
  event itu sendiri.
