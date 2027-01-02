# ADR 0155: Simpan dan publikasikan denah event

## Status
Diterima.

## Konteks
Denah yang digambar sebelumnya hanya hidup di halaman editor. Pemilik event dan admin perlu menyimpan atau memperbaruinya, sementara masyarakat perlu melihat denah yang sudah disimpan tanpa harus masuk.

## Keputusan
- Simpan satu denah per event sebagai JSON tervalidasi pada kolom `events.floor_plan`.
- Pemilik event yang disetujui dan admin dapat menyimpan atau memperbarui denah.
- Denah event yang disetujui dan bukan paket iklan dapat dilihat publik setelah disimpan.
- Tampilkan tombol publik pada kartu event hanya jika denah sudah tersimpan atau pengguna berhak mengaturnya.

## Konsekuensi
- Event lama tidak memiliki denah sampai pengelola menyimpan denah pertama kali.
- Event yang belum disetujui dan paket iklan tidak menampilkan denah untuk publik.
- Setiap event hanya memiliki satu denah; penyimpanan baru menggantikan versi sebelumnya.
