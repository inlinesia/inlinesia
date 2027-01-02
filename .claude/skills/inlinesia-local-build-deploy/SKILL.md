---
name: Inlinesia Local-Build Deployment
description: This skill should be used when the user asks to deploy Inlinesia, push changes to the Kilat hosting server, upload Vite assets, inspect Inlinesia's deployment hook, or troubleshoot production process limits. It ensures production deployments never run frontend builds on the host.
version: 1.0.0
---

# Deploy Inlinesia tanpa build di server

Kelola deployment Inlinesia dengan membangun frontend di mesin lokal atau CI terisolasi, lalu mengirim artefak jadi ke hosting. Push Git dapat memicu hook server secara langsung; jangan menganggap `git push` hanya memperbarui GitHub.

## Batas wajib

- Jangan menjalankan `npm run build`, `npm install`, Vite, Webpack, atau build frontend lain di hosting produksi.
- Jangan menjalankan `composer run setup` di hosting. Skrip `setup` proyek mencakup `npm run build`.
- Jangan push melalui remote yang dapat memicu hook lama atau hook yang belum diperiksa.
- Jangan mencoba SSH berulang kali ketika hosting menolak proses dengan `fork: Resource temporarily unavailable` atau batas proses penuh. Minta penyedia memulihkan akses/proses terlebih dahulu.
- Jangan menonaktifkan validasi TLS atau menaruh kredensial dalam file, prompt, riwayat shell, atau commit.

## Fakta deployment proyek

- Aplikasi: `/home/kilatsch/inlinesia-app`.
- Document root: `/home/kilatsch/inlinesia.kilatschool.my.id`.
- Repo bare deployment: `/home/kilatsch/deploy-inlinesia.git`.
- Sumber frontend di `resources/react/`; artefak Vite berada di `public/build/` dan tidak ikut Git.
- `scripts/install-server-auto-deploy.sh` mengatur remote `origin` agar dapat mendorong ke GitHub dan bare repo server. Hook `deploy/post-receive` menarik kode, menjalankan migrasi/cache Laravel, lalu menyalin artefak `public/build` ke document root.
- Konfigurasi `origin` lokal pernah memiliki URL push GitHub dan `kilat:/home/kilatsch/deploy-inlinesia.git`. Verifikasi konfigurasi aktual sebelum setiap push.

## Prosedur aman

1. **Periksa status dan target**
   - Baca `.ai/rules/index.md` dan aturan proyek yang cocok.
   - Jalankan `git status --short`, `git remote -v`, dan `git remote get-url --push --all origin`.
   - Baca `deploy/post-receive` serta `scripts/install-server-auto-deploy.sh`.
   - Pastikan hook yang terpasang di server tidak menjalankan npm, Vite, Webpack, atau perintah build. Jika tidak dapat memverifikasi versi hook yang terpasang, jangan deploy.
2. **Verifikasi kapasitas server**
   - Pastikan akses SSH/SFTP berfungsi dan penyedia telah memulihkan kuota proses.
   - Jika server penuh atau tidak mampu membuat proses, jangan lanjutkan deploy atau mencoba perintah berulang.
3. **Siapkan perubahan lokal**
   - Jalankan test/Pint yang relevan secara lokal.
   - Jika aset frontend berubah, jalankan `npm run build` dari root proyek lokal, bukan sesi shell SSH.
   - Pastikan `public/build/manifest.json` dan seluruh bundle yang dirujuk tersedia.
4. **Transfer artefak sebelum push**
   - Untuk perubahan frontend, unggah `public/build/` lokal ke `/home/kilatsch/inlinesia-app/public/build/` melalui SCP/SFTP sebelum push yang memicu hook.
   - Jangan menimpa `.env`, `storage`, upload pengguna, atau file runtime.
   - Hook menyalin build tersebut ke document root setelah commit ditarik. Jika hook aktif berbeda dari file repo atau tidak melakukan penyalinan, hentikan dan sesuaikan prosedur sebelum push.
5. **Deploy dan verifikasi**
   - Push hanya setelah memastikan hook yang terpasang aman dan remote target benar.
   - Verifikasi status migrasi/log hook, manifest dan bundle pada document root, serta URL halaman yang terdampak.
   - Jangan menyatakan deploy berhasil hanya karena perintah push selesai.
6. **Pulihkan dengan aman**
   - Jika deployment gagal, catat commit dan tahap yang gagal. Jangan mengulang push berkali-kali.
   - Pulihkan versi kode dan artefak secara terkoordinasi; pertahankan `.env`, database, storage, dan unggahan pengguna.

## Jika hook server belum diperbarui

`deploy/post-receive` yang saat ini tersimpan di repo adalah sumber acuan. Setelah penyedia memulihkan SSH, pasang hook baru dengan `bash scripts/install-server-auto-deploy.sh` dari mesin lokal, lalu verifikasi isi hook pada server. Jangan mendorong commit melalui remote deployment sebelum hook baru dipasang karena hook yang lama pernah menjalankan `npm run build` di server.

## Rujukan proyek

- `deploy/post-receive` — hook deployment tanpa build server.
- `scripts/install-server-auto-deploy.sh` — pemasangan hook dari mesin lokal.
- `.ai/rules/general.md` — larangan build frontend di hosting produksi.
- `resources/react/RENCANA-KERJA-AI.md` — handoff dan checklist deployment React.
