# ADR 0073: Tombol akun navbar seragam dengan penanda halaman aktif

## Status
Diterima.

## Konteks
Navbar untuk akun login menampilkan tiga gaya berbeda: Profil dan Daftarkan event berupa tautan teks, sementara Buka dasbor berupa tombol oranye. Pemilik ingin ketiganya tampil sebagai tombol yang sama, dengan tombol halaman yang sedang dibuka dibedakan. Tombol Keluar tetap merah.

## Keputusan
- Ketiga tombol memakai kelas `public-button public-button-account`.
- Kelas `is-current` ditambahkan bila route aktif:
  - `profile.show` untuk Profil,
  - `guest.dashboard` untuk Buka dasbor,
  - `event-applications.*` untuk Daftarkan event.
- `aria-current="page"` mengikuti kelas aktif.
- Gaya dasar memakai gradien sky-roll; tombol aktif memakai grad-sunny dengan shadow lebih kuat.
- Tombol Keluar tetap `public-login public-logout` dan diberi warna merah `--status-error`.
- Tamu (belum login) tidak terpengaruh; tombol Masuk/Buat akun tetap seperti semula.

## Konsekuensi
- Tiga tombol akun punya bentuk dan ukuran yang sama di semua halaman.
- Penanda aktif hanya satu tombol pada satu waktu, sesuai halaman yang dibuka.
- Tidak ada perubahan rute, controller, atau data.
