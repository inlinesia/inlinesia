# ADR 0071: Halaman admin cetak sertifikat/piagam

## Status
Diterima.

## Konteks
Belum ada fitur sertifikat/piagam. Aplikasi hanya bisa mencetak daftar peserta
lewat `window.print()` + `@media print`, tanpa pustaka PDF. Pemilik ingin halaman
khusus untuk mencetak sertifikat partisipasi/piagam penghargaan, khusus role
`admin`, tanpa memasang dependensi baru. Konsep sederhana versi 1 disetujui:
sumber data peserta event (`event_registrations`, status `approved`), satu
sertifikat per halaman, tidak menyimpan apa pun ke database.

## Keputusan
- Controller baru `app/Http/Controllers/Admin/CertificateController.php`:
  - `index` (langkah 1): validasi `event_id`/`kategori`/`hanya_lunas`, daftar
    event, peserta layak (status `approved`), filter kategori + hanya lunas;
  - `print` (langkah 2): validasi `event_id`, `peserta[]`, `judul`, `kertas`
    (`a4`|`a4-landscape`), `penandatangan_nama`, `penandatangan_jabatan`,
    `nomor_mulai`; memuat ulang peserta terpilih **dibatasi ke event ini +
    status `approved`**; judul default `SERTIFIKAT PARTISIPASI`.
- Hanya kolom non-sensitif dipakai; **NIK/paspor tidak diambil & tidak dicetak**.
- Rute di grup admin yang sudah `auth` + `role:admin`:
  `GET /admin/sertifikat` (`admin.certificates.index`),
  `GET /admin/sertifikat/cetak` (`admin.certificates.print`).
- View `resources/views/admin/certificates/index.blade.php` (dua langkah +
  pilih semua/kosongkan) memakai layout `layouts.admin`.
- View `resources/views/admin/certificates/print.blade.php` + layout minimal
  `resources/views/layouts/certificate.blade.php` + CSS
  `resources/css/certificate.css` (Vite entry; tidak mengubah `app.css`).
  Satu sertifikat per halaman (`page-break-after`), `@page size A4
  landscape/portrait`, tombol `data-print-page`, `@stack('styles')`.
- Tautan sidebar "Cetak sertifikat" di `resources/views/components/sidebar.blade.php`.
- Tanpa migration, tanpa tabel baru, tanpa pustaka PDF baru, tanpa perubahan
  dependensi; output PDF diserahkan ke "Simpan sebagai PDF" dialog cetak browser.
- Test fitur `tests/Feature/CertificatePrintTest.php`.

## Konsekuensi
- Versi 1 tidak menyimpan nomor sertifikat permanen/riwayat penerbitan; nomor
  urut hanya ditampilkan dari input `nomor_mulai` (tidak tersimpan).
- Piagam juara dengan peringkat otomatis dari hasil lomba (`RaceStandings`)
  sengaja TIDAK diubah; bisa jadi versi 2.
- `@page` global dari `account-portal.css` tetap ada, tetapi hanya halaman
  sertifikat yang memuat `certificate.css` standalone; `@page` dinamis kertas
  ditambahkan setelahnya di halaman ini.
- Sengaja TIDAK diubah: sistem role, daftar peserta, alur cetak yang sudah ada,
  dan area kode lain di luar fitur ini.
