# ADR 0112: Keputusan atlet di bagan cukup dropdown dengan tombol pensil

## Status
Diterima.

## Konteks
ADR 0109 menaruh enam tombol cepat per atlet di bagan (Finis, Tidak muncul, DNF, DSQ, Ulangi, Tunda). Pemilik proyek menilai jumlah tombol itu terlalu banyak. Keputusan atlet seharusnya cukup diambil lewat dropdown, dengan satu tombol pensil di sebelah kanan nama atlet.

## Keputusan
- Baris atlet pada bagan hanya menampilkan: nomor lane, BIB, nama, dropdown status (Finis/Tidak muncul/DNF/DSQ/Ulangi), isian posisi (dan waktu untuk sistem timer), dan satu tombol pensil di kanan.
- Tombol pensil berjenis `type=button` dan hanya memfokuskan dropdown status atlet tersebut; ia bukan tombol simpan.
- Seluruh tombol cepat per atlet dihapus dari bagan, termasuk tombol Tunda dan formulir penundanya. Penundaan atlet tetap tersedia di halaman hari lomba.
- JS handler tombol cepat bagan dihapus; yang tersisa adalah pengosongan/pengisian otomatis posisi dari perubahan dropdown dan fokus dari tombol pensil.
- Tombol "Eksekusi heat" per heat tetap menjadi satu-satunya tombol simpan hasil di bagan.

## Konsekuensi
- Keputusan tiap atlet diambil dari satu tempat yang konsisten: dropdown di kanan namanya, dan panitia tidak lagi disuguhi lima tombol status kecil per atlet.
- Hasil tetap tersimpan lewat endpoint eksekusi heat yang sama; peserta tetap tidak melihat kontrol apa pun.
