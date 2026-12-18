# ADR 0128: Semua Pemenang Langsung Podium Dicatat di Podium

## Status
Diterima.

## Konteks
Pada pengaturan bagan, penyisihan bisa diatur "Langsung podium". Dalam mode ini
setiap heat penyisihan menentukan podiumnya sendiri, sehingga beberapa atlet
bisa mendapatkan peringkat yang sama (misalnya dua juara 1 dari dua heat).

`EventRaceBracketController::podium()` menggabungkan seluruh hasil heat menjadi
satu urutan global lalu mengambil satu atlet per peringkat. Akibatnya juara 1
heat kedua geser menjadi "Juara 2", dan pemenang lainnya hilang dari podium.
Tampilan podium juga hanya mengambil `firstWhere('rank', $rank)`, jadi hanya
satu nama yang tampil per peringkat.

## Keputusan
- Saat babak penentu bermode `podium`, podium disusun per heat: semua atlet
  dengan `place` yang sama masuk ke peringkat podium yang sama. Urutan dalam
  satu peringkat memakai waktu finis, lalu id pendaftaran, sebagai pengurut
  tambahan.
- Sortir global lintas heat tetap dipakai untuk format babak biasa (final,
  semifinal, dan seterusnya) yang tidak bermode `podium`.
- Satu pendaftaran hanya dihitung sekali (`unique` berdasarkan id pendaftaran).
- Tampilan podium mengambil **semua** entri per peringkat (`where('rank', $rank)`),
  bukan hanya yang pertama, termasuk daftar peringkat di luar tiga besar.
- Perubahan dibuka dengan test yang gagal lebih dulu (RED: hanya 1 juara 1,
  expected 2), lalu perbaikan dan verifikasi ulang (GREEN).

## Konsekuensi
- Dua heat dengan juara 1 masing-masing kini menampilkan dua nama di peringkat
  Juara 1, bukan satu Juara 1 dan satu Juara 2.
- Peringkat yang belum terisi tetap tampil kosong ("Belum ditentukan").
- Tes baru `test_langsung_podium_from_penyisihan_records_every_heat_winner_in_the_podium`
  memeriksa data podium dan nama yang benar-benar tampil di kolom podium.
- Seluruh `EventRaceFormatTest.php` lolos: 64 tes, 471 assertion.
- Mode babak biasa tidak berubah perilakunya.
