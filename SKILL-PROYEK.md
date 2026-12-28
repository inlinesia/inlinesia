# SKILL-PROYEK — inlinesia

Dipasang 16 Desember 2026. File ini adalah daftar skill yang WAJIB dimuat agent
sebelum mengerjakan tugas yang relevan di proyek ini (pakai tool `skill`).
Penerapan tahap ini bersifat read-only: kode aplikasi TIDAK diubah.
Perbaikan dari temuan cek dicatat di file ini sebagai langkah berikutnya
dan hanya dikerjakan setelah disetujui pemilik proyek.

## Skill yang diterapkan di proyek ini

- **`laravel-patterns`** — Pola Laravel modern (routing, controller, migrasi, middleware). Pakai saat: saat menulis/mengubah fitur Laravel.
- **`laravel-tdd`** — Testing Laravel: PHPUnit/Pest, factory, mocking, HTTP test. Pakai saat: saat menambah fitur atau memperbaiki bug Laravel.
- **`laravel-security`** — Audit keamanan Laravel: auth, upload, CSRF, konfigurasi produksi. Pakai saat: saat menyentuh login/upload/data sensitif atau sebelum live.
- **`laravel-verification`** — Loop verifikasi sebelum selesai/PR: test, lint, security scan, review diff. Pakai saat: sebelum menyatakan tugas selesai di proyek Laravel.
- **`tdd-workflow`** — Disiplin test-dulu secara umum (red-green-refactor, coverage). Pakai saat: saat membuat fitur/bugfix apa pun.
- **`database-migrations`** — Migrasi database aman, reversible, zero-downtime. Pakai saat: saat mengubah skema database.
- **`deployment-patterns`** — Pola CI/CD, container, health check, rollback. Pakai saat: saat menyiapkan pipeline deploy.
- **`production-audit`** — Audit kesiapan produksi dari bukti lokal (tanpa kirim data keluar). Pakai saat: sebelum deploy/go-live.
- **`ponytail-audit`** — Audit kualitas seluruh repo: bug, keamanan, load, tes hilang, utang, yang bisa dihapus. Pakai saat: saat review besar-besaran (read-only, tidak mengubah kode).

## Hasil cek awal (read-only, 16 Desember 2026)

- `php artisan test --compact` → TIMEOUT 240 detik di sesi ini (belum terverifikasi, jalankan manual bila perlu).

## Langkah perbaikan berikutnya (belum dikerjakan)

- Kerjakan temuan dari cek di atas satu per satu dengan skill terkait,
  setelah persetujuan pemilik. Jangan ubah perilaku aplikasi tanpa test.
