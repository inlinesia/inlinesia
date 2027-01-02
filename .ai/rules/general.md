---
paths:
  - '**'
---

# General

## Wajib commit dan push setelah selesai mengerjakan
Setiap kali selesai mengerjakan tugas, wajib git pull, git add, git commit, dan git push ke server sebelum menyatakan selesai. Ini owner decision K9 (pemutus konflik): menggantikan aturan lama 'usahakan pull/push' dan menang atas aturan lain yang bertentangan. Urutan: pull -> verifikasi (Pint + tes terdampak) -> add -> commit -> push. Pengecualian: tidak ada perubahan, atau push gagal karena autentikasi/jaringan (lapor ke pemilik). Konflik merge Git tetap ditanyakan terlebih dahulu.

## Jangan build di server produksi
Jangan pernah menjalankan build frontend (npm/yarn/pnpm/Vite/Webpack) di server produksi atau shared hosting. Build secara lokal atau di CI terisolasi, unggah artefak yang sudah jadi, dan periksa hook deployment sebelum push. Jika hook membangun di server atau perilakunya belum jelas, hentikan deployment sampai hook diperbaiki/dinonaktifkan.
