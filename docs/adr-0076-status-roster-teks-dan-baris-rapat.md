# ADR 0076: Status roster berupa teks berwarna dan baris lebih rapat

## Status
Diterima.

## Konteks
Pada tabel daftar peserta, kolom status memakai gaya pill dengan border, padding, dan latar sehingga tampak seperti tombol. Pemilik ingin status cukup dibedakan lewat warna teks. Tinggi baris tabel juga dirasa terlalu boros tempat.

## Keputusan
- Pada tema Ceria, `.guest-registration-status` di dalam `.event-roster-table` tidak memakai padding, border, radius, latar, maupun shadow; hanya teks tebal berwarna.
  - `approved`: hijau (`--color-sky-deep`)
  - `pending`: oranye (`--color-coral-deep`)
  - `rejected`: merah (`--status-error`)
- Padding sel tabel diperkecil: header `6px 12px`, baris `5px 12px`, baris grup KU `7px 12px`.
- Status lain di luar tabel roster tidak diubah.

## Konsekuensi
- Lebih banyak peserta muat dalam satu layar tanpa mengubah konten atau kolom.
- Status tetap mudah dibedakan dari warna.
- Tidak ada perubahan data, rute, atau logika status.
