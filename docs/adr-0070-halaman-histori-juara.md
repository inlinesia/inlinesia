# ADR 0070: Halaman histori juara publik

## Status
Diterima.

## Konteks
Inlinesia belum punya arsip juara yang bisa dilihat publik. Data hasil lomba sudah tersimpan pada `EventRaceEntry`, dan `RaceStandings` sudah menghitung peringkat serta penanda juara. Pemilik menginginkan halaman publik yang menampilkan juara otomatis dari hasil tersebut, tanpa input manual.

## Keputusan
- Route publik `/juara` (`champions.index`) dengan controller `ChampionController` dan view `publik/juara/index.blade.php`.
- `ChampionHistory` mengumpulkan event `approved` yang memiliki hasil `finished`, lalu mengambil juara dari `RaceStandings::forCategory()` berdasarkan `is_champion`.
- Data yang tampil: BIB, nama atlet, klub, KU, mata lomba, peringkat, serta waktu/skor. NIK dan data kontak tidak ditampilkan.
- Halaman menyediakan filter tahun, event, KU, mata lomba, dan pencarian atlet/klub.
- Cache `champion-history` dipakai selama 10 menit dan dihapus otomatis setiap hasil babak disimpan (`EventRaceDayController@updateHeat`).
- Tautan dipasang di footer publik dan kartu "Histori juara" di beranda, bukan di navbar.
- `RaceStandings` kini ikut memuat `bib_number` saat eager-load registration.

## Konsekuensi
- Juara selalu mengikuti hasil lomba; perubahan hasil akan tampil setelah cache dibersihkan oleh controller.
- Event tanpa hasil tidak muncul di arsip, walaupun statusnya approved.
- Tidak ada perubahan pada cara panitia mengisi atau mengubah hasil lomba.
