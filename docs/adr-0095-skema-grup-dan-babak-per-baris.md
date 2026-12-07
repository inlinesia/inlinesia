# ADR 0095: Skema grup dan babak per baris urutan perlombaan

## Status
Diterima.

## Konteks
Halaman **Atur Grup/Babak** yang lama sudah dihapus. Pemilik meminta pengaturan
baru dibuka dari setiap baris daftar **Urutan perlombaan**, lalu langsung
menampilkan setting dalam bentuk denah sistem gugur: ukuran babak, grup,
semifinal, final, peserta per race, dan jumlah juara.

## Keputusan
- Setiap baris urutan perlombaan untuk admin/pemilik mendapat tombol
  **Atur Grup/Babak**.
- Rute baru `owner.events.race.scheme` dan `owner.events.race.scheme.update`
  memakai query `kategori`, `mata_lomba`, dan `gender` karena nama KU dan mata
  lomba bisa berisi spasi atau simbol.
- Halaman baru menampilkan ringkasan angka, denah tahapan dari babak awal
  sampai juara, dan form setting yang dapat disimpan.
- Setting tetap disimpan per pasangan KU + mata lomba, sesuai struktur
  `event_category_race_settings`. Jumlah peserta dihitung untuk gender pada
  baris yang dibuka; aturannya berlaku untuk putra dan putri.
- Menyimpan setting menarik rilis susunan lama (`released_at = null`) karena
  susunan lama belum tentu cocok dengan aturan baru.
- Halaman hanya dapat dibuka admin atau pemilik event. Peserta dan peran lain
  tetap read-only pada daftar urutan dan tidak melihat tombol ini.

## Konsekuensi
- Panitia dapat melihat akibat sebuah setting sebelum bertanding tanpa harus
  kembali ke halaman lama.
- Angka pada denah adalah perkiraan dari jumlah peserta saat halaman dibuka;
  susunan babak yang benar-benar dibuat tetap dihitung oleh `RaceHeatBuilder`.
- Belum ada aksi membuat atau merilis babak dari halaman ini; fokus halaman
  baru adalah skema dan penyimpanan setting. Aksi babak tetap ada di halaman
  hari lomba sampai sistem pengganti berikutnya dibuat.
- Tidak ada perubahan pada hasil, grup, atau babak yang sudah ada saat setting
  disimpan.
