# ADR 0129: Hapus Tombol Hari Lomba dari Kartu Event Saya

## Status
Diterima.

## Konteks
Pada halaman dasbor-peserta, kartu "Event saya" menampilkan tombol "Hari lomba"
untuk pemilik event dan admin. Halaman hari lomba kini sudah diwakili bagan
turnamen (halaman hari lomba memuat tautan "Bagan turnamen"), sehingga tombol
tersebut hanya menambah duplikasi navigasi di kartu event.

## Keputusan
- Menghapus blok tautan `owner.events.race.day` beserta syarat tampilnya
  (`$isAdmin || ($ownedEvent->submitted_by === $user->id && approved)`) dari
  `resources/views/verified/dashboard.blade.php`.
- Tombol lain pada kartu event (Lihat semua atlet, Ubah event, Atur KU &
  Kategori, Urutan lomba, Kelola keuangan, dan sebagainya) tidak diubah.
- Rute `owner.events.race.day` dan halamannya tetap ada; yang dihapus hanya
  tautan dari kartu event saya.
- Test `test_dashboard_and_category_page_no_longer_link_to_the_removed_format_page`
  diperbarui: dashboard kini harus tidak menampilkan teks "Hari lomba" maupun
  URL rute hari lomba.

## Konsekuensi
- Pemilik dan admin tidak lagi melihat tombol "Hari lomba" di kartu event saya.
- RED terverifikasi sebelum perbaikan (dashboard masih memuat tautan), GREEN
  setelah perbaikan.
- `EventRaceFormatTest.php` lolos 64 tes / 472 assertion; `GuestDashboardTest.php`
  dan `AdminDashboardThemeTest.php` lolos 9 tes / 80 assertion.
- Perubahan hanya menyentuh tampilan kartu; tidak ada perubahan data atau rute.
