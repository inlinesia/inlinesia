# ADR 0072: Akses daftar untuk peserta lunas dan tombol sponsor di dasbor

## Status
Diterima.

## Konteks
Peserta yang sudah membayar penuh pada sebuah event belum memiliki tombol untuk melihat daftar peserta di dasbornya, meskipun panitia sudah merilis daftar. Selain itu, tombol "Sponsori event ini" baru ada di halaman `/lomba`, bukan di kartu Event tersedia pada dasbor.

## Keputusan
- `GuestDashboardController` mengirim `paidEventIds`: event dari pendaftaran milik user yang berstatus `paid` dan tidak dibatalkan.
- Kartu **Event tersedia** menampilkan tautan daftar peserta setelah daftar dirilis. Label:
  - **Lihat semua peserta** untuk admin, pemilik event, dan peserta lunas pada event itu;
  - **Lihat peserta** untuk akun terverifikasi lain.
- Baris **Pendaftaran saya** juga mendapat tombol **Lihat semua peserta** bila pendaftaran lunas dan daftar sudah dirilis.
- Tombol **Sponsori event ini** ditambahkan ke kartu Event tersedia di dasbor, melengkapi tombol yang sudah ada di `/lomba` agar tersedia untuk semua role.
- Izin server tidak diubah: akses daftar tetap hanya untuk owner/admin atau event yang daftarnya sudah dirilis.

## Konsekuensi
- Peserta lunas tidak bisa melihat daftar sebelum panitia merilisnya, sesuai keputusan pemilik.
- Tombol sponsor tampil di halaman publik maupun dasbor, untuk tamu dan seluruh role akun.
- Tidak ada perubahan pada `event_tier`, pembayaran, atau mekanisme rilis daftar.
