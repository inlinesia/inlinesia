# ADR 0114: Nama atlet menjadi tombol pembuka modal keputusan

## Status
Diterima.

## Konteks
ADR 0109–0112 menaruh kontrol keputusan yang terlihat di baris atlet (tombol cepat, lalu dropdown dengan tombol pensil). Pemilik proyek menilai tampilan itu masih terlalu banyak tombol dan kurang rapi. Keputusan atlet seharusnya diambil dari satu tempat yang jelas: nama atlet itu sendiri adalah tombolnya, klik membuka modal, dan tombol-tombol eksekusi di dalam modal memakai kata lengkap tanpa singkatan.

## Keputusan
- Untuk pengelola, nama atlet yang sudah punya entry dirender sebagai tombol (`data-bracket-athlete`); nama peserta dan atlet tanpa entry tetap teks biasa.
- Satu modal bersama (`#bracketAthleteDialog`, elemen `dialog` native) dibuka dari nama atlet mana pun. Modal menampilkan nama atlet, heat/babak, BIB, dan keputusan saat ini.
- Modal berisi tombol eksekusi berkelengkapan penuh tanpa singkatan: "Tandai Finis", "Tandai Tidak Muncul", "Tandai Tidak Menyelesaikan Perlombaan", "Tandai Diskualifikasi", dan "Ulangi Keputusan" — menggantikan label singkatan DNF/DSQ.
- Modal juga memuat isian Urutan Finis dan Waktu Finis (sistem timer). Tombol keputusan menerapkan status beserta isian itu ke field tersembunyi pada baris atlet tersebut, lalu mengirim formulir eksekusi heat-nya. Status selain finis mengosongkan urutan/waktu; finis tanpa urutan pada sistem non-timer mengisi urutan kosong pertama; finis pada sistem timer wajib mengisi waktu di modal.
- Dropdown status dan tombol pensil di baris atlet dihapus. Field status/posisi/waktu tetap ada di dalam formulir, hanya tidak terlihat, sehingga endpoint eksekusi tidak berubah.
- Tombol "Eksekusi heat" tetap ada sebagai jalur simpan seluruh heat dari formulir yang sama.

## Konsekuensi
- Baris bagan menjadi bersih: hanya nomor lane, BIB, nama atlet (sebagai tombol), dan tanda lolos/posisi. Seluruh keputusan terpusat di modal.
- Peserta tetap tidak melihat tombol nama, modal, maupun kontrol eksekusi apa pun.
