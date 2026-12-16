# ADR 0125: Perubahan Orang per Heat Menyusun Ulang Babak Lanjutan yang Belum Dijalankan

## Status
Diterima.

## Konteks
Di halaman bagan turnamen, panitia bisa mengubah Mode, Orang/heat, dan Lolos pada
tiap kartu babak. Namun heat babak lanjutan sudah terbentuk otomatis begitu babak
sebelumnya dieksekusi. Saat panitia kemudian mengubah orang per heat (misalnya
menjadi 3 per heat pada mode "Langsung Podium"), heat yang sudah ada tidak disusun
ulang, sehingga tampilan tetap memakai ukuran heat lama (misalnya 5 orang per heat)
walaupun pengaturan baru sudah tersimpan.

## Keputusan
- Setelah pengaturan bagan disimpan, babak lanjutan yang mode/orang-per-heat-nya
  berubah dan belum punya hasil disusun ulang dari hasil babak sebelumnya dengan
  ukuran heat yang baru.
- Babak sesudahnya yang belum dijalankan dikosongkan, karena pesertanya akan
  tersusun ulang otomatis dari hasil baru.
- Babak yang sudah punya hasil tidak disentuh sama sekali; panitia harus memakai
  tombol reset bila ingin menyusun ulang dari awal.
- Perubahan hanya berlaku pada babak perempat final, semifinal, dan final; babak
  penyisihan tetap ditangani jalur penyusunan yang sudah ada.

## Konsekuensi
- Pengaturan orang per heat langsung terlihat pada kotak heat yang belum
  dijalankan, termasuk pada mode "Langsung Podium".
- Hasil yang sudah tercatat aman: tidak ada heat berisi hasil yang dihapus diam-diam.
- Bila babak sebelumnya belum menghasilkan peserta finis, susunan lama dibiarkan
  sampai ada hasil yang bisa dipakai untuk menyusun ulang.
