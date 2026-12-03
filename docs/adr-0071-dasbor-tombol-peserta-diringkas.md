# ADR 0071: Tombol peserta di dasbor pemilik diringkas

## Status
Diterima.

## Konteks
Kartu event pada dasbor pemilik menampilkan dua tombol berbeda — "Kelola peserta & pembayaran" dan "Lihat semua atlet" — yang mengarah ke rute yang sama. Selain itu, tombol "Rilis daftar peserta sekarang" juga tampil di dasbor padahal aksi tersebut sudah tersedia di halaman kelola peserta.

## Keputusan
- Dua tombol menuju `events.registrations.index` digabung menjadi satu tombol **Lihat semua atlet** untuk pemilik/admin. Untuk akun lain yang melihat daftar yang sudah dirilis, label tetap **Lihat peserta · read-only**.
- Tombol **Rilis daftar peserta sekarang** dihapus dari dasbor. Endpoint `events.registrations.publish` dan tombol di halaman kelola peserta tidak diubah.
- Tes yang menuntut label lama diperbarui.

## Konsekuensi
- Dasbor lebih ringkas dan tidak lagi menampilkan dua tautan identik.
- Alur merilis daftar tetap bisa dilakukan dari halaman kelola peserta.
- Tidak ada perubahan rute, controller, atau data.
