---
name: Deploy Cepat Inlinesia
description: Baca peta proyek lebih dulu, lalu paralelkan verifikasi, build, dan deploy Inlinesia dengan sub-agent agar rilis lebih cepat
---

# Deploy Cepat Inlinesia

Gunakan skill ini setiap kali selesai mengubah kode Inlinesia dan akan commit/push/deploy, atau saat diminta mempercepat proses deploy.

## Aturan utama

1. **Baca peta proyek dulu.** Sebelum mencari file, baca `docs/peta-proyek.md` bagian 0, 1, dan 2. Gunakan tabel "Peta area → file" untuk memilih file yang harus dibuka, bukan menebak path.
2. **Jangan menyunting inventaris otomatis** di `docs/peta-proyek.md`. Regenerate dengan `php scripts/generate-peta-proyek.php` setelah ada rute/file baru.
3. **Sub-agent hanya mengerjakan tugas yang tidak saling menimpa.** Commit, push, dan konflik Git tetap ditangani agen utama.
4. **Ikuti aturan proyek**: `.ai/rules/index.md` dan `.ai/rules/general.md` tetap berlaku, termasuk ADR wajib untuk perubahan kode dan commit/push wajib.

## Alur kerja

### Fase 1 — Pahami perubahan (serial)

1. Baca `.ai/rules/index.md` dan semua rule yang cocok dengan path yang diubah.
2. Baca `docs/peta-proyek.md` bagian 0/1/2.
3. Baca file terdampak satu per satu sesuai peta.
4. Buat ADR baru di `docs/adr-NNNN-<slug>.md` bila perubahan menyentuh kode/perilaku.

### Fase 2 — Rapikan dulu (serial)

Jalankan Pint **sebelum** paralel, karena Pint mengubah file PHP:

```sh
vendor/bin/pint --dirty --format agent
```

### Fase 3 — Paralelkan tugas independen

Gunakan `subagent` untuk menjalankan ini bersamaan. Beri tiap agent instruksi eksplisit dan minta ringkasan hasil, bukan commit/push.

- **Agent A — Tes**: `php artisan test --compact`. Laporkan jumlah tes dan kegagalan.
- **Agent B — Aset**: hanya bila CSS/JS berubah; jalankan `npm run build` dan laporkan nama file CSS/JS baru dari `public/build/assets`.
- **Agent C — Peta**: hanya bila rute/file bertambah atau berkurang; jalankan `php scripts/generate-peta-proyek.php`.

Catatan: Agent B dan C boleh menulis file berbeda. Agent A hanya membaca. Jangan menaruh keduanya dalam satu worktree yang sama jika memungkinkan konflik.

### Fase 4 — Commit & push (serial, agen utama)

```sh
git pull --ff-only
git add <file yang diubah>
git commit -m "..."
git push origin master
```

Jika terjadi konflik merge, **berhenti dan tanyakan pemilik proyek**.

### Fase 5 — Paralelkan verifikasi produksi

Setelah push berhasil, jalankan bersamaan:

- **Agent A — Server**: cek `git -C /home/kilatsch/inlinesia-app rev-parse --short HEAD`, `php artisan migrate:status`, dan status cache.
- **Agent B — Aset**: salin build lokal ke server:
  ```sh
  scp -r public/build kilat:/home/kilatsch/inlinesia-app/public/
  ssh kilat "cd /home/kilatsch/inlinesia-app && rm -rf /home/kilatsch/inlinesia.kilatschool.my.id/build && cp -a public/build /home/kilatsch/inlinesia.kilatschool.my.id/build"
  ```
  **Penting**: hook `post-receive` menyalin build ke docroot **saat push**, jadi kalau build berubah, salin build lokal ke server **sebelum push** atau ulangi salinan docroot setelah push seperti di atas.

## Jebakan khusus proyek ini

- Hook deploy ada di `/home/kilatsch/deploy-inlinesia.git/hooks/post-receive`; **tidak ikut ter-update** otomatis saat `deploy/post-receive` di repo diubah. Scp manual hook ke server bila file itu disunting.
- Hook sudah menjalankan `migrate`, `storage:link`, `route:clear`, `view:cache`, dan `config:cache`; jangan mengulangnya tanpa alasan.
- Build Vite **tidak** ikut ter-commit; harus disalin manual ke `APP/public/build` dan docroot.
- SSH alias ke produksi: `kilat`.
- Aplikasi: `/home/kilatsch/inlinesia-app`; docroot: `/home/kilatsch/inlinesia.kilatschool.my.id`.

## Detail

Lihat `references/deploy-checklist.md` untuk urutan perintah lengkap dan contoh penggunaan sub-agent.
