# ADR 0157: Tampilkan Rincian Validasi Denah

## Status
Diterima.

## Konteks
Saat server menolak penyimpanan denah dengan HTTP 422, editor hanya menampilkan kode status. Rincian validasi yang dikirim Laravel tidak terlihat, sehingga pengguna tidak tahu elemen atau nilai mana yang perlu diperbaiki.

## Keputusan
- Editor membaca respons JSON validasi HTTP 422 dan menampilkan hingga tiga rincian field yang ditolak.
- Aturan validasi backend dan format data denah tidak diubah.

## Konsekuensi
- Pengguna mendapat petunjuk konkret saat penyimpanan ditolak.
- Perubahan ini lokal saja dan belum diterapkan di server.
