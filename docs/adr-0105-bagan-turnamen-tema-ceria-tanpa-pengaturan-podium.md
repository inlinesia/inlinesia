# ADR 0105: Bagan turnamen mengikuti tema Ceria dan tanpa pengaturan podium

## Status
Diterima.

## Konteks
Bagan turnamen masih memakai gaya putih-hitam tegas dari contoh `Bagan.html`, sementara aplikasi memakai tema Ceria sebagai tema bawaan. Pemilik meminta seluruh bagian bagan menyesuaikan tema Ceria. Pemilik juga menilai dropdown pengaturan pada kolom podium tidak perlu karena podium adalah tujuan akhir dan tidak ada babak setelahnya.

## Keputusan
- Seluruh gaya bagan memakai token Ceria: `--text-primary`, `--text-secondary`, `--border-ink`, `--border-soft`, `--bg-surface`, `--bg-canvas`, `--bg-soft-sky`, `--bg-soft-lemon`, `--grad-sky-roll`, `--grad-sunny`, `--grad-berry-pop`, `--radius-*`, `--shadow-sticker*`, serta `--font-display`/`--font-body`.
- Kepala heat dibedakan per tahap: Penyisihan memakai gradasi langit-mint, Perempat Final gradasi kuning-jingga, Semifinal gradasi berry-ungu, dan Final kuning lemon. Babak yang dilewati memakai warna netral.
- Kartu pengaturan, kotak heat, baris peserta, badge BIB, tanda lolos, kartu simpan, tombol, dan garis penghubung SVG ikut memakai warna tinta Ceria dengan sudut membulat dan bayangan stiker.
- Podium memakai kepala gradasi kuning-jingga; blok juara 1 kuning, juara 2 biru lembut, dan juara 3 jingga.
- Dropdown mode pada kartu podium dihapus. Form pengaturan hanya memuat empat babak (Penyisihan, Perempat Final, Semifinal, Final); nilai podium disimpan sebagai `normal` dan tidak dapat diubah.
- Validasi tetap menerima kiriman lama yang masih menyertakan podium, tetapi nilainya diabaikan.

## Konsekuensi
- Tampilan bagan menyatu dengan halaman Ceria lainnya, termasuk saat layar di-zoom.
- Tidak ada lagi pengaturan yang tidak bermakna pada podium.
- Konfigurasi podium lama yang mungkin berisi `skip` akan diabaikan saat ditampilkan dan dinormalkan menjadi `normal` saat pengaturan disimpan.
- Tidak ada perubahan pada data pendaftaran, grup, babak, atau hasil perlombaan.
