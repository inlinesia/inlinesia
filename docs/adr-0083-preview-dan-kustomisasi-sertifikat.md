# ADR 0083: Preview dan Kustomisasi Sertifikat

## Status
Diterima.

## Konteks
Admin perlu melihat contoh sertifikat sebelum mencetak, menyesuaikan tema serta tipografi, dan menambahkan tanda tangan maupun stempel pada hasil cetak.

## Keputusan
- Menampilkan satu preview sertifikat yang mengikuti tema, orientasi kertas, font, ukuran huruf, tanda tangan, dan stempel yang dipilih.
- Menyediakan pilihan font dan ukuran terpisah untuk judul, nama peserta, dan isi sertifikat.
- Menambahkan unggahan PNG opsional untuk tanda tangan dan stempel, dibatasi maksimal 2 MB per file dan hanya dipakai untuk satu batch cetak.
- Menggunakan POST multipart untuk formulir cetak baru; endpoint GET lama tetap tersedia untuk kompatibilitas.
- Mengirim gambar sebagai data URI pada halaman hasil cetak tanpa menyimpannya ke disk atau database.

## Konsekuensi
- Admin dapat memeriksa tampilan serta membuat cetakan dengan tipografi dan gambar yang disesuaikan.
- File gambar tidak tersimpan dan harus diunggah kembali untuk batch cetak berikutnya.
- Halaman cetak yang dihasilkan membawa data PNG di dalam HTML sehingga ukuran respons bertambah.
- Perubahan tidak mengubah data peserta maupun skema database.
