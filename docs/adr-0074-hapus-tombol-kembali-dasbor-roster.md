# ADR 0074: Hapus tombol kembali ke dasbor pada roster non-pemilik

## Status
Diterima.

## Konteks
Pada halaman daftar peserta yang dilihat akun terverifikasi non-pemilik, tombol "← Dasbor peserta" tampil berdampingan dengan Export PDF. Pemilik menilai tombol itu sudah diwakili navbar, sehingga tidak perlu di roster.

## Keputusan
- Cabang `@elseif (auth()->check())` yang menampilkan "← Dasbor peserta" dihapus.
- Tombol "← Kembali ke kelola event" tetap tampil untuk pemilik/admin.
- Tombol "← Kembali ke daftar lomba" tetap tampil untuk tamu.
- Tes non-pemilik memastikan tautan tersebut tidak muncul.

## Konsekuensi
- Tampilan roster non-pemilik lebih bersih.
- Navigasi ke dasbor tetap tersedia lewat navbar.
- Tidak ada perubahan rute atau izin akses roster.
