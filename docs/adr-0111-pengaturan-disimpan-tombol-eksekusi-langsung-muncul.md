# ADR 0111: Simpan pengaturan + rilis bagan cukup — tanpa susun heat dan tanpa siapkan peserta

## Status
Diterima.

## Konteks
ADR 0109–0110 masih menyisakan langkah susun heat eksplisit ("Susun peserta", "Siapkan peserta", "Susun {tahap}") sebelum tombol eksekusi atlet di bagan bisa dipakai. Pemilik proyek menilai langkah-langkah itu terlalu ribet: pengaturan babak yang disimpan (mode, orang per heat, yang lolos, sistem nilai) dan perilis bagan seharusnya sudah cukup untuk memunculkan tombol eksekusi, tanpa menunggu hari lomba dan tanpa menyusun heat secara manual.

## Keputusan
- Penyusunan heat penyisihan terjadi otomatis di belakang layar dari pengaturan babak yang tersimpan pada tiga titik: saat pengaturan disimpan (`saveSettings`), saat bagan dirilis (`release` dengan nilai 1), dan saat pengelola membuka bagan yang sudah dirilis tetapi heat-nya belum pernah tersusun. Bila belum ada peserta atau hasil sudah tersimpan, susunan yang ada tidak disentuh.
- Gerbang "Siapkan peserta" dihapus dari bagan: tombol eksekusi atlet langsung terlihat untuk pengelola pada heat yang sudah tersusun, kapan pun bagannya dibuka.
- Tombol "Susun peserta" dan "Susun {tahap}" dihapus dari bagan. Tahap berikutnya (perempat final/semifinal/final) tersusun otomatis pada `executeHeat` begitu seluruh heat tahap sebelumnya selesai, mengikuti tangga format dan pengaturan babak yang tersimpan.
- Catatan pada kotak heat yang belum tersusun kini menjelaskan perilaku otomatis tersebut; atlet yang belum masuk heat diarahkan menyimpan ulang pengaturan babak.
- Endpoint hari lomba (susun/siapkan/advance manual) tidak diubah dan tetap tersedia; bagan tidak lagi bergantung padanya.

## Konsekuensi
- Alur panitia di bagan menjadi: atur babak → Simpan pengaturan → Simpan bagan (rilis) → tombol eksekusi per atlet langsung muncul dan bisa dipakai kapan saja.
- Menyimpan ulang pengaturan sebelum ada hasil menyusun ulang heat penyisihan dari pengaturan terbaru; setelah ada hasil, penyusunan otomatis berhenti agar hasil tidak terhapus.
- Peserta tetap tidak melihat tombol eksekusi apa pun; tombol hanya untuk pengelola.
