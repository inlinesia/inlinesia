# ADR 0078: Tombol lihat semua peserta pindah ke kepala kartu Pendaftaran saya

## Status
Diterima.

## Konteks
Tombol "Lihat semua peserta" tampil di kolom Aksi pada setiap baris tabel "Pendaftaran saya". Pemilik ingin tombol itu dipindah ke kanan atas kartu, di samping keterangan jumlah peserta, supaya kolom Aksi tidak penuh dan tombol lebih mudah ditemukan.

## Keputusan
- Tautan "Lihat semua peserta" dihapus dari baris tabel.
- Tautan ditampilkan sekali di `.guest-dashboard-section-actions`, setelah keterangan `{{ $registrations->count() }} peserta`.
- Tautan memakai pendaftaran pertama yang sudah lunas dan event-nya sudah merilis daftar peserta.
- Tidak ada tautan bila belum ada pendaftaran lunas pada event yang daftarnya dirilis.

## Konsekuensi
- Kolom Aksi hanya berisi aksi per peserta (edit, pembatalan, WhatsApp).
- Tombol roster berada di posisi tetap di kepala kartu.
- Bila peserta punya beberapa event yang daftarnya dirilis, tombol mengarah ke event dari pendaftaran terbaru yang memenuhi syarat.
- Tidak ada perubahan rute, izin, atau data.
