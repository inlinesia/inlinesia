# ADR 0082: Pilihan Tema Sertifikat Cetak

## Status
Diterima.

## Konteks
Halaman cetak sertifikat/piagam admin sebelumnya hanya memiliki satu tampilan klasik. Pemilik meminta beberapa pilihan tema supaya sertifikat yang sudah siap cetak lebih menarik dan bisa disesuaikan dengan acara.

## Keputusan
- Menambahkan enum `App\Enums\CertificateTheme` dengan tiga tema: `klasik`, `emas`, dan `modern`.
- Formulir pemilihan peserta mendapat pilihan radio tema beserta swatch kecil dan deskripsi singkat.
- Parameter cetak `tema` divalidasi memakai `Rule::enum(CertificateTheme::class)`; tema tidak valid ditolak.
- Setiap lembar sertifikat mendapat kelas `certificate--<tema>`; tema bawaan adalah `klasik`.
- Tema diimplementasikan sebagai variasi CSS pada `resources/css/certificate.css`, termasuk penyesuaian warna cetak hitam-putih.
- Tes baru memastikan pilihan tema tampil, tema terpilih diterapkan ke semua lembar, default klasik, dan tema invalid ditolak.

## Konsekuensi
- Admin dapat memilih tampilan sertifikat sebelum mencetak atau menyimpan PDF.
- Tidak ada data sertifikat baru yang disimpan ke database.
- Build CSS sertifikat perlu diperbarui dan disalin ke server produksi.
- URL cetak lama tanpa parameter `tema` tetap memakai tema klasik.