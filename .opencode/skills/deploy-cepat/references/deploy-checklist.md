# Checklist deploy Inlinesia

## 1. Baca peta dulu

```sh
cat .ai/rules/index.md
cat .ai/rules/general.md
sed -n '1,80p' docs/peta-proyek.md
```

Cari area yang sesuai di tabel "Peta area → file" sebelum membuka source code.

## 2. Sebelum paralel

```sh
vendor/bin/pint --dirty --format agent
```

Periksa `git status --short` untuk memastikan file yang berubah sesuai ADR dan permintaan.

## 3. Paralel (contoh prompt sub-agent)

- Agen tes:

  > Jalankan `php artisan test --compact` di `C:\damai\coding\inlinesia`. Laporkan jumlah tes, pass/fail, dan ringkasan kegagalan. Jangan commit atau push.

- Agen aset (hanya jika CSS/JS berubah):

  > Jalankan `npm run build` di `C:\damai\coding\inlinesia`. Laporkan nama file CSS/JS baru di `public/build/assets`. Jangan commit atau push.

- Agen peta (hanya jika rute/file berubah):

  > Jalankan `php scripts/generate-peta-proyek.php` di `C:\damai\coding\inlinesia`. Laporkan hasilnya. Jangan commit atau push.

## 4. Commit & push (serial)

```sh
git pull --ff-only
git add <file>
git commit -m "..."
git push origin master
```

Konflik merge → berhenti, tanyakan pemilik.

## 5. Jika `deploy/post-receive` disunting

Salin hook ke server **sebelum push**:

```sh
scp deploy/post-receive kilat:/home/kilatsch/deploy-inlinesia.git/hooks/post-receive
ssh kilat "chmod +x /home/kilatsch/deploy-inlinesia.git/hooks/post-receive"
```

## 6. Build berubah

Salin build ke app server sebelum push bila ingin hook langsung menyalin versi terbaru ke docroot:

```sh
scp -r public/build kilat:/home/kilatsch/inlinesia-app/public/
```

Atau, bila sudah terlanjur push, ulangi setelah push:

```sh
scp -r public/build kilat:/home/kilatsch/inlinesia-app/public/
ssh kilat "cd /home/kilatsch/inlinesia-app && rm -rf /home/kilatsch/inlinesia.kilatschool.my.id/build && cp -a public/build /home/kilatsch/inlinesia.kilatschool.my.id/build"
```

## 7. Verifikasi produksi (bisa paralel)

```sh
ssh kilat "cd /home/kilatsch/inlinesia-app && git rev-parse --short HEAD"
ssh kilat "cd /home/kilatsch/inlinesia-app && php artisan migrate:status | tail -5"
curl -s -o /dev/null -w '%{http_code}\n' https://inlinesia.kilatschool.my.id/
```
