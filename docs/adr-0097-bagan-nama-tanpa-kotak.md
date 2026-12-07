# ADR 0097: Bagan nama peserta tanpa kotak di Babak 1

## Status
Diterima.

## Konteks
Halaman skema grup dan babak (`scheme.blade.php`) menampilkan bagan empat kolom: Babak 1, Semifinal, Final, dan Juara. Pada kolom Babak 1, setiap nama peserta sebelumnya dibungkus dalam kotak `.bracket-race-box` yang memiliki border. Pemilik ingin setiap nama ditampilkan sebagai teks biasa tanpa kotak/border di sekelilingnya.

## Keputusan
- Menghapus class `.bracket-race-box` dan border yang memelilingi setiap nama peserta di kolom Babak 1.
- Setiap nama peserta sekarang render sebagai elemen `<span class="bracket-race-name">` yang hanyalah teks biasa (tanpa border, background, atau padding kotak besar).
- Label "Grup X" tetap ditampilkan di atas daftar nama dengan class `.bracket-race-group`.
- Empat kolom bagan (Babak 1, Semifinal, Final, Juara) tetap sama, tidak ada perubahan pada struktur kolom atau logika perhitungan.
- Tidak ada perubahan pada penyimpanan setting, data grup, atau babak.

## Konsekuensi
- Tampilan nama peserta di kolom Babak 1 lebih ringkas dan tidak lagi terlihat seperti kotak terpisah per nama.
- Stil CSS lama (`.bracket-team.bracket-race-box`, `.bracket-race-box strong`, `.bracket-race-box span`) dihapus dan diganti dengan `.bracket-race-group`, `.bracket-race-names`, dan `.bracket-race-name`.
- Perubahan hanya berlaku pada tampilan bagan, bukan pada form pengaturan atau data yang disimpan.
