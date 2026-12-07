# ADR 0098: Bagan turnamen menampilkan seluruh atlet pada kolom penyisihan

## Status
Diterima.

## Konteks
Halaman bagan turnamen (`resources/views/verified/events/race/bracket.blade.php`) dibuka dari tombol **Bagan Turnamen** pada kartu pembagian KU di halaman daftar peserta. Sebelumnya kolom penyisihan hanya menampilkan nama atlet dari babak yang sudah finis (maksimal delapan) tanpa nomor BIB, sehingga bagan terlihat kosong sebelum hari lomba dan tidak bisa dipakai untuk memeriksa siapa saja yang sudah dikategorikan. ADR 0097 juga menghapus kotak per nama; permintaan terbaru pemilik mengembalikan kotak per atlet.

## Keputusan
- Bagan selalu memakai lima kolom berurutan: **Penyisihan**, **Perempat Final**, **Semifinal**, **Final**, dan **Juara**.
- Kolom penyisihan memuat seluruh atlet yang sudah masuk KU dan mata lomba ini, memakai aturan yang sama dengan penyusun babak (`RaceHeatBuilder::entrantsFor`): diterima panitia, sudah membayar (kecuali event gratis), dan pendaftarannya tidak dibatalkan.
- Atlet di kolom penyisihan diurutkan natural berdasarkan nomor BIB lalu nama; BIB kosong diletakkan di akhir.
- Setiap atlet dibungkus kotak berisi badge nomor BIB dan nama lengkap.
- Kolom perempat final sampai juara dikosongkan dengan label **Menunggu pemenang** sampai babak terkait memiliki atlet berstatus finis. Juara diambil dari posisi teratas final sebanyak `champion_count`.
- Tahap yang tidak dipakai format tetap ditampilkan sebagai kolom bertanda **Tidak dipakai** supaya alur lima tahap konsisten.
- Tautan kembali di halaman bagan diarahkan ke daftar peserta, bukan ke halaman hari lomba.

## Konsekuensi
- Bagan langsung berguna setelah atlet dikategorikan, tanpa menunggu grup atau babak disusun.
- Nama di kolom penyisihan berasal dari data pendaftaran, bukan hasil babak; hasil babak tetap muncul di kolom tahap berikutnya saat sudah ditetapkan.
- Tidak ada perubahan pada penyimpanan setting, data grup, atau babak yang sudah tersusun.
- ADR 0097 (nama tanpa kotak) tidak berlaku lagi untuk halaman bagan ini.
