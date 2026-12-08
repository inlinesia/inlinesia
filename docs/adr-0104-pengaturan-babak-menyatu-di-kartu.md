# ADR 0104: Pengaturan babak menyatu di kartu tiap babak

## Status
Diterima.

## Konteks
ADR 0103 menaruh pengaturan mode, orang per heat, dan jumlah lolos pada kartu tabel tersendiri di atas bagan. Pemilik menilai kartu itu memakan tempat karena menduplikasi informasi yang sudah ada di kartu tiap babak.

## Keputusan
- Kartu pengaturan terpisah dihapus beserta tabel dan gayanya.
- Setiap kartu babak (Penyisihan, Perempat Final, Semifinal, Final) sekarang memuat langsung:
  - dropdown **Mode** (normal/dilewati/langsung podium),
  - input **Orang/heat**,
  - input **Lolos**.
- Kartu podium memuat dropdown **Mode podium** dengan nilai per heat/lolos tersembunyi.
- Satu form membungkus seluruh kolom bagan dan tombol **Simpan pengaturan** diletakkan di toolbar, sehingga semua nilai tersimpan sekaligus lewat route yang sudah ada.
- Peserta yang hanya membaca melihat input yang sama dalam keadaan nonaktif; form simpan hanya dirender untuk pengelola.
- Ringkasan hasil hitung tetap tampil di bawah input setiap kartu.

## Konsekuensi
- Tidak ada lagi ruang vertikal terbuang untuk tabel pengaturan terpisah.
- Nilai tiap babak terlihat berdampingan dengan heat dan kotak nama yang dipengaruhinya.
- Tidak ada perubahan pada struktur data `bracket_config`, route, atau perhitungan piramid.
