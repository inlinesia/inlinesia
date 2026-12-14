# ADR 0121: Eksekusi poin dan timer memakai input sesuai sistemnya

## Status
Diterima.

## Konteks
Pemilik proyek melaporkan bahwa setelah menyetel sistem poin atau timer, eksekusi atlet tetap memakai urutan finis. Penyebabnya: modal keputusan selalu meminta Urutan Finis untuk semua sistem, dan untuk sistem poin nilai poin selalu diturunkan dari urutan itu, sehingga pilihan sistem di pengaturan tidak terlihat pengaruhnya pada saat eksekusi.

## Keputusan
- Modal keputusan menampilkan field sesuai sistem yang disetel: Urutan Finis hanya untuk sistem gugur, Poin hanya untuk sistem poin, dan Waktu Finis hanya untuk sistem timer.
- Sistem poin menerima isian poin langsung dari panitia per atlet (`entries.*.points`). Poin tersimpan apa adanya, dan urutan finis atlet di heat diturunkan dari peringkat poinnya di heat tersebut. Jalur lama berisi urutan finis tanpa poin tetap didukung dan poinnya diturunkan dari urutan seperti sebelumnya.
- Sistem timer hanya memakai Waktu Finis; urutan ditentukan otomatis dari waktu tercepat dan isian urutan dari modal tidak dipakai.
- Sistem gugur tetap memakai Urutan Finis seperti sebelumnya.
- Peringkat kelolosan tidak berubah: poin memakai total poin terbanyak, timer memakai waktu tercepat, gugur memakai urutan finis terkecil — kini masing-masing dari input yang sesuai sistemnya.

## Konsekuensi
- Menyetel sistem poin menukar isian modal menjadi Poin, dan kelolosan ditentukan poin yang diisi panitia, bukan tebakan urutan.
- Menyetel sistem timer menghilangkan isian urutan dari modal; urutan terbentuk sendiri dari waktu yang diisi.
