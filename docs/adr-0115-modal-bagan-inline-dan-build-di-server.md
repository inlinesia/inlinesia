# ADR 0115: Handler modal bagan inline dan build asset di server

## Status
Diterima.

## Konteks
Klik nama atlet di bagan tidak memberi respons di situs ter-deploy. Penyebabnya terverifikasi dari `deploy/post-receive`: hook deploy menarik kode dari git tetapi tidak pernah menjalankan `npm run build`, lalu menyalin folder `public/build` lama yang sudah ada di server. Folder itu tidak ikut ter-commit (`.gitignore`), jadi perubahan `resources/js/race.js` dari mesin pengembang tidak pernah sampai ke situs; handler modal di bundle lama mencari tombol pensil yang sudah tidak ada.

## Keputusan
- Handler modal keputusan atlet dipindah dari `resources/js/race.js` ke script inline di `bracket.blade.php` (mengikuti pola script penghubung yang sudah inline), sehingga selalu ter-deploy bersama blade melalui tarikan git dan bersihnya view cache di hook deploy.
- Handler lama yang sama di `resources/js/race.js` dihapus agar tidak ganda saat bundle suatu hari dibangun ulang.
- `deploy/post-receive` di repo diperbarui untuk menjalankan `npm run build` di server sebelum menyalin folder build (dengan peringatan non-fatal bila npm tidak ada atau build gagal). File hook di server perlu disalin ulang dari file repo ini agar berlaku.

## Konsekuensi
- Modal bagan berfungsi di situs ter-deploy tanpa menunggu build asset di server diperbaiki.
- Perubahan JS lain di luar bagan tetap memerlukan build asset di server; dengan hook baru, build itu terjadi otomatis pada setiap deploy.
