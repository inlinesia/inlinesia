# ADR 0164: Saran Klub pada Profil dan Logo Direktori

## Status
Diterima.

## Konteks
Kolom klub/instansi pada profil hanya menerima teks bebas sehingga pengguna tidak dapat memilih nama yang sudah terdaftar. Profil klub juga belum menyediakan logo, sementara direktori publik perlu menampilkan identitas klub dengan konsisten pada halaman Blade dan React.

## Keputusan
- Sediakan saran nama dari direktori klub pada form profil Blade dan React, disertai label peran yang sesuai dengan akun.
- Normalisasikan nama klub dan gunakan kembali entri yang cocok saat profil disimpan; pengelola klub dapat mengklaim entri yang belum memiliki pemilik.
- Simpan entri baru dari akun non-pengelola tanpa memberi kepemilikan klub.
- Tambahkan upload logo yang divalidasi pada form pengelola klub dan tampilkan logo pada halaman edit serta direktori publik.
- Pertahankan otorisasi yang ada: hanya pemilik klub yang dapat mengubah profil klub.

## Konsekuensi
- Nama klub/instansi baru tetap dapat diketik dan disimpan tanpa pemaksaan memilih saran.
- Direktori dapat memuat entri baru yang belum memiliki pengelola; pengelola klub dapat mengklaimnya bila belum dimiliki.
- File logo tersimpan pada disk publik agar dapat ditampilkan kepada semua pengunjung.
- Tabel keanggotaan klub dan hak pengeditan oleh anggota tidak ditambahkan.
