# ADR 0086: Pemisahan Grup/Babak per KU, Mata Lomba, dan Gender

## Status
Diterima.

## Konteks
Halaman Atur Grup/Babak sebelumnya hanya membedakan peserta berdasarkan KU
(kategori) dan mata lomba. Akibatnya atlet putra dan putri bisa masuk ke grup
atau babak yang sama walaupun KU-nya bukan KU campuran. Pilihan "campuran"
sudah ada di aturan kategori, tetapi penyusun babak belum memakainya.

Pemisahan juga harus tetap aman untuk data lama. Susunan yang sudah pernah
dibuat tidak boleh hilang atau berubah diam-diam saat migrasi dijalankan.

## Keputusan
- Menambahkan kolom `gender` pada `event_race_groups`, `event_race_heats`, dan
  `event_race_entries`, lalu memasukkan gender ke kunci unik grup/babak agar
  Grup 1 putra dan Grup 1 putri bisa hidup berdampingan.
- Mengisi gender data lama dari pendaftaran. Babak/grup lama yang sudah
  tercampur dibiarkan kosong dan akan terpisah setelah panitia menekan
  "Susun ulang".
- `RaceHeatBuilder` mengelompokkan peserta per gender sebelum membagi babak.
  KU campuran (`gender_group = mixed` atau nama mengandung "campuran"/"mixed")
  tetap memakai satu kelompok gabungan.
- Penyusunan tahap lanjutan (penyisihan, semifinal, final) dijalankan per
  gender. Kursi semifinal/final dihitung ulang di dalam gender masing-masing,
  sehingga putra dan putri tidak berebut kursi yang sama.
- Penundaan atlet hanya mencari slot pada babak dengan gender yang sama.
- Label grup menampilkan gender, misalnya "Grup 1 · Putra" dan
  "Grup 1 · Putri"; KU campuran tetap "Grup 1".
- Kartu Atur Grup/Babak menampilkan jumlah peserta per gender dan memakai
  jumlah kelompok terbesar untuk pratinjau angka otomatis.
- Peringkat papan hasil dihitung ulang di dalam gender masing-masing agar
  juara putri tidak tampil sebagai juara gabungan. Tabel hasil menambahkan
  kolom Gender.
- Judul halaman diseragamkan menjadi "Atur Grup/Babak".

## Konsekuensi
- Susunan baru otomatis memisahkan putra dan putri pada KU bukan campuran.
- Susunan lama yang sudah tercampur tidak dipecah otomatis oleh migrasi;
  panitia perlu menekan "Susun ulang" pada kartu terkait. Ini sengaja dipilih
  agar hasil dan susunan yang sudah berjalan tidak berubah tanpa persetujuan.
- KU campuran tetap boleh mempertemukan beda gender sesuai permintaan.
- Alur sertifikat, BIB, roster, sponsor, histori juara, stiker, dan label
  "Atur Grup/Babak" tidak diubah selain penyesuaian gender pada label grup dan
  papan hasil.
- Dibutuhkan build aset frontend karena teks bantuan pada JavaScript berubah.
