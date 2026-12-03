# ADR 0077: Roster publik menampilkan gender dan nomor BIB

## Status
Diterima.

## Konteks
Halaman daftar peserta yang sudah dirilis untuk non-pemilik hanya memuat kolom BIB, Nama, KU, Mata lomba, dan Klub. Nilai BIB selalu tampil "—" karena query non-pemilik tidak memilih kolom `bib_number`, dan kolom Gender belum ditampilkan.

## Keputusan
- Query roster non-pemilik ikut memilih `bib_number`, sehingga nomor BIB yang sudah ditetapkan panitia tampil di tabel.
- Tabel read-only menambahkan kolom **Gender** setelah Nama, dengan nilai Laki-laki/Perempuan.
- `colspan` baris judul KU disesuaikan menjadi 6.
- Keterangan tabel diubah menjadi "Informasi kontak, identitas, dan pembayaran tidak ditampilkan" agar tidak menyebut gender sebagai biodata yang disembunyikan.
- Tes non-pemilik memastikan BIB `0001`/`0002` dan kolom Gender tampil.

## Konsekuensi
- Peserta dapat melihat BIB dan gender peserta lain pada daftar yang sudah dirilis.
- Tidak ada data kontak, NIK, alamat, atau pembayaran yang ikut terbuka.
- Tidak ada perubahan rute, izin, atau logika status.
