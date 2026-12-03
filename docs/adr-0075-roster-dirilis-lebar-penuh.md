# ADR 0075: Kartu roster dirilis memenuhi lebar layar

## Status
Diterima.

## Konteks
Kartu daftar peserta yang sudah dirilis masih memakai kontainer terpusat, sehingga menyisakan ruang kosong di kiri dan kanan. Pemilik ingin lebarnya sama seperti bagian "Pendaftaran saya" pada dasbor peserta.

## Keputusan
- Halaman roster non-pemilik diberi kelas `public-roster-page` pada `<body>`.
- Kontainer publik, header, dan `profile-page` mengikuti aturan full-width yang sama dengan `guest-dashboard-page`: tanpa max-width, padding sisi 16px, header tanpa radius dan tanpa border samping.
- Kartu roster dan pembungkus tabel memakai lebar 100% tanpa radius pada tema Ceria.
- Halaman kelola peserta (`$canManage`) tidak berubah.

## Konsekuensi
- Roster yang dirilis tampil penuh dari kiri ke kanan pada layar besar maupun kecil.
- Tidak ada perubahan data, rute, atau izin akses roster.
- Tampilan cetak/A4 tidak diubah.
