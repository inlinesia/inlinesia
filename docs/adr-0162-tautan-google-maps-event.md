# ADR 0162: Tautan Google Maps pada Identitas Event

## Status
Diterima.

## Konteks
Pengelola event perlu menyimpan lokasi Google Maps agar peserta dapat langsung membuka petunjuk lokasi dari kartu event.

## Keputusan
- Menambahkan kolom `google_maps_link` yang opsional pada event.
- Memvalidasi tautan agar hanya menuju format URL Google Maps yang didukung.
- Menambahkan isian pada form Blade dan React, lalu menampilkan tautan pada kartu event publik dan dashboard.

## Konsekuensi
- Event lama tetap valid tanpa tautan dan tidak menampilkan tombol peta.
- Tautan yang tersedia dibuka langsung ke Google Maps pada tab baru.
- Tidak ada perubahan pada alamat venue teks atau alur pengajuan dan persetujuan event.
