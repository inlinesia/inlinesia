# ADR 0156: Interaksi Denah dengan Tarik dan Layar Penuh

## Status
Diterima.

## Konteks
Garis sebelumnya dibuat dengan dua klik dan objek ditempatkan tanpa menentukan ukurannya di kanvas. Tombol edit terpisah dari elemen yang dipilih, sementara kontrol yang menumpuk di atas mengurangi ruang untuk denah, terutama di layar ponsel.

## Keputusan
- Garis dan objek dibuat dengan satu gerakan tarik-lepas, disertai pratinjau selama digambar.
- Aksi edit muncul di dekat garis, objek, atau teks yang dipilih; kontrol ukuran objek ikut berada di panel tersebut.
- Kontrol denah diringkas dalam satu toolbar dan dilengkapi mode layar penuh dengan fallback untuk peramban yang tidak mendukung Fullscreen API.

## Konsekuensi
- Ukuran awal objek ditentukan oleh area tarik; pengguna masih dapat mengubah ukurannya setelah objek dipilih.
- Format penyimpanan denah, hak edit, dan tampilan publik tidak berubah.
- Perubahan ini disiapkan lokal dan belum diterapkan di server yang sedang merespons HTTP 503.
