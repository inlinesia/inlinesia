# ADR 0103: Pengaturan per babak pada bagan dan piramid kursi berlipat

## Status
Diterima.

## Konteks
Pemilik meminta halaman bagan punya pengaturan sendiri untuk setiap babak
(Penyisihan, Perempat Final, Semifinal, Final, Podium):
- pilihan mode **normal / dilewati / langsung podium**;
- jumlah **orang per heat**;
- jumlah **yang lolos ke babak berikutnya**.

Pemilik juga menemukan piramid belum benar: bila 3 heat masing-masing
meloloskan 2 orang, babak berikutnya seharusnya berisi 6 kotak nama; bila
masing-masing meloloskan 3 orang, seharusnya 9 kotak. Sebelumnya jumlah kursi
dibatasi setting `semi_finalists`/`finalists` sehingga bisa lebih sedikit.

## Keputusan
- Tambah kolom JSON `bracket_config` pada `event_category_race_settings`
  lewat migrasi baru. Isinya per babak: `mode`, `per_heat`, dan `advance`.
- `EventCategoryRaceSetting::bracketConfig()` menggabungkan nilai tersimpan
  dengan nilai bawaan dari setting perlombaan yang sudah ada.
- Halaman bagan menampilkan tabel pengaturan lima babak. Mode memakai pilihan
  dari `EventCategoryRaceSetting::BRACKET_MODES`; angka per heat dan lolos
  divalidasi 1–50 dengan `advance` tidak boleh melebihi `per_heat`.
- Perhitungan piramid dihitung berurutan:
  - jumlah heat = banyak kelompok berisi `per_heat` dari peserta yang masuk;
  - kursi lolos = jumlah `min(advance, peserta di heat)` untuk semua heat;
  - mode **dilewati** meneruskan seluruh peserta tanpa mengurangi jumlah;
  - mode **langsung podium** menghentikan tahap berikutnya dan mengisi kolom
    podium dari peserta yang lolos.
- Kotak nama tiap babak mengikuti jumlah kursi hasil perhitungan. Bila data
  babak sudah tersusun, nama asli dan tanda lolos ditempelkan ke kotak
  tersebut; bila belum, kotak tampil kosong menunggu pemenang.
- Menyimpan pengaturan juga menyelaraskan `runners_per_heat`, `qualify_count`,
  `stages`, `semi_finalists`, dan `finalists` supaya mesin hari lomba memakai
  angka babak awal yang sama.

## Konsekuensi
- Piramid sekarang mengikuti aritmetika heat × lolos, bukan batas kursi
  semifinal/final yang lama.
- Mengubah pengaturan akan menyusun ulang tampilan bagan; data grup, babak,
  dan hasil yang sudah ada tidak dihapus.
- Hanya pengelola event/admin yang dapat menyimpan pengaturan; peserta tetap
  hanya membaca bagan yang sudah dirilis.
- Kolom yang dilewati tetap tampil samar supaya alur lima tahap konsisten.
