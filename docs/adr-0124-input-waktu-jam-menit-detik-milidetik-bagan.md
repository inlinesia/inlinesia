# ADR 0124: Input Waktu Jam:Menit:Detik:Milidetik di Modal Bagan Turnamen

## Status
Diterima.

## Konteks
Pada halaman bagan turnamen, sistem nilai `timer` meminta waktu finis atlet. Sebelumnya
modal keputusan atlet hanya menyediakan satu kolom teks bebas dengan placeholder
`1:23.45` (menit:detik.milidetik). Format itu membingungkan panitia yang membaca
stopwatch dalam bentuk jam:menit:detik:milidetik, dan salah ketik membuat server menolak
waktu (pesan "Waktu harus ditulis sebagai mm:ss.ddd").

## Keputusan
- Kolom tunggal diganti empat input terpisah: Jam, Menit, Detik, Milidetik dengan
  placeholder `00:00:00:000`, ditampilkan hanya saat sistem nilai `timer`.
- Setiap input hanya menerima angka dan dibatasi panjangnya (2/2/2/3 digit).
- Validasi di modal: menit dan detik maksimal 59, milidetik maksimal 999, dan waktu
  tidak boleh kosong/`00:00:00:000`.
- Nilai gabungan dikonversi kembali ke format yang diterima server (`mm:ss.ddd`,
  contoh `83:12.450` untuk 1 jam 23 menit 12 detik 450 milidetik) sebelum dikirim,
  sehingga backend dan format penyimpanan `time_ms` tidak berubah.
- Saat modal dibuka, waktu tersimpan dikonversi balik ke empat bagian agar bisa
  diperbaiki tanpa mengetik ulang.
- Tampilan memakai gaya kartu modal yang sudah ada (tema Ceria), dengan pemisah `:`
  antar bagian.

## Konsekuensi
- Panitia bisa mengisi waktu persis seperti yang terbaca di stopwatch, dan kesalahan
  rentang (mis. detik 75) ditolak langsung di modal dengan pesan jelas.
- Tidak ada perubahan pada controller, model `EventRaceEntry`, atau format simpan
  `time_ms`; halaman lain yang memakai waktu tetap berjalan seperti sebelumnya.
- Input inline tersembunyi di baris atlet tetap berisi format lama `mm:ss.ddd`
  karena itulah nilai yang dikirim ke server.
