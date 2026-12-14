# ADR 0110: Bagan turnamen mandiri — susun, siapkan, eksekusi, dan lanjut babak dari bagan

## Status
Diterima.

## Konteks
ADR 0109 menaruh kontrol eksekusi per atlet di bagan, tetapi kotak heat yang belum tersusun masih memberi catatan "Susun peserta dulu di halaman Kelola hasil, lalu kembali ke bagan" dan kepala bagan menautkan kembali ke halaman Hari Lomba/Kelola hasil. Itu bertentangan dengan maksud penggabungan: bagan turnamen harus bisa menjalankan seluruh alur perlombaan sendiri — menyusun peserta, menyiapkan grup, mengeksekusi hasil per atlet, dan menyusun tahap berikutnya — tanpa mampir ke halaman lain.

## Keputusan
- Catatan yang menyuruh ke halaman Kelola hasil dihapus; kepala bagan tidak lagi menautkan ke halaman hari lomba.
- Bila heat penyisihan belum tersusun dan ada atlet berkategori, kartu tindakan di atas bagan menawarkan tombol "Susun peserta" (endpoint `owner.events.race.heats.build` yang sama) langsung di halaman bagan.
- Eksekusi atlet terbuka setelah grup heat disiapkan; tombol "Siapkan peserta" per grup kini berada pada kotak heat pertama grupnya di bagan (endpoint prepare yang sama), menggantikan gerbang yang sebelumnya hanya ada di halaman hari lomba.
- Tiap kolom babak yang tahapnya belum tersusun menampilkan kartu "Susun {label}" yang aktif begitu seluruh heat tahap sebelumnya selesai (kemajuan dihitung dengan `RaceStandings::stageProgress`, endpoint advance yang sama).
- Pesan status/peringatan susun dan lanjut babak (session) kini ditampilkan di bagan.
- Halaman hari lomba tidak dihapus dalam keputusan ini: rute, halaman, dan link dasbornya tetap ada karena halaman itu juga memuat papan hasil klasemen yang belum terwakili di bagan. Tidak ada alur bagan yang lagi bergantung padanya.

## Konsekuensi
- Panitia dapat menyelesaikan satu kategori + mata lomba penuh — susun penyisihan, siapkan grup, eksekusi semua babak, sampai podium — hanya dari halaman bagan turnamen.
- Tombol eksekusi atlet kini muncul setelah grup disiapkan (satu klik di bagan itu sendiri), sama seperti perilaku sebelumnya di halaman hari lomba; peserta tetap tidak melihat tombol apa pun.
- Penghapusan halaman hari lomba menjadi langkah bersih-bersih terpisah bila papan hasil juga dipindahkan ke bagan.
