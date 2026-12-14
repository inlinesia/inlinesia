# ADR 0117: Babak lanjutan yang belum disetel memakai satu heat untuk semua yang lolos

## Status
Diterima.

## Konteks
Rumus babak berikutnya masih memotong peserta lolos memakai orang-per-heat bawaan turunan. Contoh yang ditentukan pemilik proyek: 15 peserta dibagi 3 heat @5, diambil 3 per heat, sehingga lolos 9 peserta. Kesembilan peserta itu seharusnya menjadi satu heat perempat final secara default selama orang-per-heat babak berikutnya belum disetel di pengaturan bagan.

## Keputusan
- Ditambahkan `EventCategoryRaceSetting::bracketStagePerHeat()` yang hanya mengembalikan nilai yang benar-benar tersimpan di pengaturan bagan, atau null bila belum pernah disetel.
- Penyusunan babak berikutnya (`RaceHeatBuilder::advance`) memakai nilai tersimpan itu bila ada; bila belum disetel, seluruh peserta lolos disusun dalam satu heat.
- Proyeksi bagan (`EventRaceBracketController::projection` saat menampilkan bagan) memakai aturan yang sama: babak lanjutan yang belum disetel diproyeksikan sebagai satu heat berisi seluruh pesertanya.
- Saat pengaturan bagan disimpan, nilai orang-per-heat babak lanjutan yang sama dengan bawaan yang tampil di formulir dan sebelumnya belum disetel tidak disimpan sebagai "sudah disetel", sehingga default satu heat tetap berlaku sampai panitia mengubah angka itu sendiri.
- Nilai yang disetel eksplisit (berbeda dari bawaan, atau sudah tersimpan sebelumnya) tetap dipakai untuk memotong peserta lolos menjadi beberapa heat.

## Konsekuensi
- Contoh 15 peserta @5 lolos 3 per heat menghasilkan 9 peserta dalam tepat satu heat perempat final, baik di proyeksi bagan maupun susunan otomatisnya.
- Babak lanjutan yang memang ingin dibagi beberapa heat harus disetel angka orang-per-heatnya di kartu babak pengaturan bagan.
