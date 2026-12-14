# ADR 0123: Field eksekusi hanya dirender untuk sistem yang aktif

## Status
Diterima.

## Konteks
Pemilik proyek menegaskan batas field eksekusi per sistem: sistem gugur tidak perlu poin dan timer; sistem poin tidak perlu urutan finis dan timer; sistem timer tidak perlu poin dan urutan finis. Implementasi ADR 0121–0122 menyembunyikan field yang tidak relevan dengan atribut `hidden`, tetapi field-field itu tetap ada di halaman dan bergantung pada CSS untuk tidak terlihat.

## Keputusan
- Modal keputusan hanya merender satu field nilai sesuai sistem aktif: Urutan Finis untuk sistem gugur, Poin untuk sistem poin, atau Waktu Finis untuk sistem timer. Field sistem lain tidak ada di HTML sama sekali.
- Field tersembunyi di baris atlet (status/posisi/poin/waktu untuk formulir heat) mengikuti aturan yang sama: hanya input milik sistem aktif yang dirender.
- Teks poin pada ringkasan keputusan saat ini di modal hanya ditampilkan untuk sistem poin.

## Konsekuensi
- Tidak ada lagi field eksekusi sistem lain yang mengintip tampil di modal maupun di DOM untuk sistem yang aktif.
- JS modal tetap aman untuk field yang tidak dirender karena semua akses input dijaga dengan pemeriksaan tipe elemen.
