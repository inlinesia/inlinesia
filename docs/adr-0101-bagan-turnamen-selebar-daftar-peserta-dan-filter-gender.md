# ADR 0101: Bagan turnamen selebar daftar peserta dan terpisah per gender

## Status
Diterima.

## Konteks
Dua masalah tampilan pada halaman bagan turnamen:
1. Kartu bagan belum memenuhi lebar layar seperti kartu daftar peserta. Penyebabnya, halaman bagan memakai body class `auth-page` saja, sehingga `.public-site` masih dibatasi lebar 1600px dengan padding kiri-kanan 7.1%. Halaman daftar peserta menghapus batas itu lewat aturan full-bleed.
2. Tombol **Bagan Turnamen** di kartu pembagian KU hanya mengirim kategori dan mata lomba, tidak gender. Akibatnya atlet putra dan putri tercampur pada satu bagan, padahal kartu pembagian KU menampilkan baris terpisah per gender.

## Keputusan
- Halaman bagan memakai body class tambahan `event-bracket-page`.
- Aturan `body.event-bracket-page .public-site` menghapus batas lebar dan padding samping, dan header dibuat menempel penuh seperti halaman daftar peserta.
- Tautan bagan dari kartu pembagian KU ikut mengirim `gender` milik baris yang diklik.
- Controller bagan membaca `gender` (`male`/`female`); nilai lain atau kosong berarti semua gender.
- Filter gender diterapkan pada daftar atlet, baris entry heat, heat yang ditampilkan, ringkasan kolom, dan podium. Heat campuran hanya menampilkan baris dengan gender yang dipilih.
- Judul bagan menampilkan KU · mata lomba · gender agar pengelola tahu konteks yang sedang dibuka.

## Konsekuensi
- Bagan kini memakai lebar layar penuh seperti daftar peserta.
- Klik dari baris Putra atau Putri hanya menampilkan atlet gender tersebut; membuka URL langsung tanpa parameter gender tetap menampilkan semuanya.
- Tidak ada perubahan pada data pendaftaran, grup, babak, atau hasil perlombaan.
