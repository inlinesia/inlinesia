# ADR 0166: Build Frontend di Luar Server Produksi

## Status
Diterima.

## Konteks
Hook deployment Inlinesia sebelumnya menjalankan `npm run build` di shared hosting. Hosting memiliki batas proses yang ketat dan proses build berpotensi menghabiskan kapasitas sehingga akses terminal dan deployment terganggu. Artefak `public/build` tidak dilacak Git, jadi harus dipindahkan secara eksplisit ke server.

## Keputusan
- Build frontend hanya dijalankan di mesin lokal atau CI terisolasi.
- Hook `deploy/post-receive` tidak lagi menjalankan npm/Vite; hook hanya menggunakan artefak lokal yang sudah diunggah dan menyalinnya ke document root.
- Panduan root, skill Inlinesia, skill web umum, dan checklist React menyatakan larangan build di server serta kewajiban memeriksa push URL dan hook sebelum deploy.
- ADR 0115 yang menyebut build di server tetap dipertahankan sebagai catatan historis dan digantikan oleh keputusan ini.

## Konsekuensi
Perubahan frontend perlu di-build lokal/CI dan diunggah ke `public/build` aplikasi sebelum push yang men-trigger hook. Deploy kode tanpa perubahan frontend dapat memakai artefak terakhir yang telah diunggah. Hook server yang sudah terpasang harus diperbarui secara terpisah sebelum push deployment berikutnya; perubahan file hook di repo saja tidak mengubah hook remote.
