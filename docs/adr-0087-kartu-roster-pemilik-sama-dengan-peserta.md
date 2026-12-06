# ADR 0087: Kartu roster pemilik event memakai ukuran yang sama dengan peserta

## Status
Diterima.

## Konteks
Halaman daftar peserta dipakai oleh dua peran: pemilik event (mode kelola) dan
peserta event (mode read-only). Sebelumnya kelas `public-roster-page` pada
`<body>` hanya dipasang untuk peserta, sehingga kartu roster pemilik event
tetap memakai kontainer terpusat yang lebih sempit. Pemilik meminta ukuran
kartu peserta kejuaraan pada mode kelola disamakan dengan tampilan peserta.

## Keputusan
- Kelas `auth-page public-roster-page` sekarang dipasang untuk kedua peran.
- Aturan CSS full-width yang sudah ada dipakai bersama: kontainer publik,
  header, `profile-page`, kartu roster, dan pembungkus tabel.
- Tidak ada perubahan query, filter, izin akses, atau isi kolom roster.
- ADR 0075 yang sebelumnya hanya memberlakukan lebar penuh untuk non-pemilik
  digantikan oleh keputusan ini.

## Konsekuensi
- Kartu daftar peserta pemilik event tampil selebar layar seperti tampilan
  peserta, termasuk pada tema Ceria.
- Bagian pengelolaan di atas tabel (pembagian KU dan rilis daftar) ikut memakai
  kontainer lebar yang sama karena berada di halaman yang sama.
- Tidak ada perubahan pada data, rute, izin, pagination, atau tampilan cetak.
- Tidak diperlukan build ulang aset frontend; hanya cache Blade yang perlu
  diperbarui saat deploy.
