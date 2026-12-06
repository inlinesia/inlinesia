# ADR 0090: Urutan perlombaan disusun dari daftar KU peserta

## Status
Diterima.

## Konteks
Kartu **Pembagian KU** di halaman peserta hanya menampilkan ringkasan KU dan
tombol **Bagikan KU otomatis**. Tombol itu mengubah kategori peserta secara
massal, padahal kategori sudah diberikan saat pembayaran dikonfirmasi satu per
satu. Pemilik meminta kartu itu menjadi daftar urutan perlombaan yang bisa
diatur: dipisah putra/putri, memuat mata lomba dan jumlah peserta, dapat
digeser, lalu disimpan sebagai jadwal hari lomba.

## Keputusan
- Kolom `race_order` (JSON, nullable) ditambahkan pada tabel `events` dan
  dicast sebagai array di model `Event`.
- Service `RaceDaySchedule` menyusun blok **KU + gender + mata lomba** dari
  peserta yang sudah lunas dan tidak dibatalkan. Satu peserta dengan dua mata
  lomba muncul di dua blok.
- Urutan tersimpan dipakai lebih dulu. Blok baru yang belum pernah disimpan
  diletakkan di bagian akhir, sehingga peserta baru tidak mengacak urutan lama.
- Judul kartu diganti menjadi **Urutan perlombaan**. Setiap baris menampilkan
  nomor, KU, gender, mata lomba, dan jumlah peserta.
- Pemilik dan admin dapat menggeser baris atau memakai tombol naik/turun, lalu
  menekan **Simpan**. Peran lain melihat daftar yang sama secara read-only.
- Rute `events.registrations.race-order.update` menyimpan urutan ke event.
  Hanya pemilik event atau admin yang boleh menyimpan, dan hanya untuk event
  yang sudah disetujui.
- Halaman **Urutan lomba** menampilkan jadwal tersimpan dan mengurutkan bagian
  serta grup sesuai posisi itu. Halaman **Hari lomba** memakai posisi yang sama
  saat mengurutkan grup pada satu KU dan mata lomba.
- Rute `events.registrations.categories.assign`, method `assignCategories()`,
  service `AssignRegistrationCategories`, tombol **Bagikan KU otomatis**, dan
  ringkasan hasilnya dihapus. Kategori peserta kini hanya berasal dari
  konfirmasi pembayaran atau penyuntingan data peserta.

## Konsekuensi
- Urutan hanya memuat peserta lunas yang sudah memiliki KU. Peserta lunas tanpa
  KU ditandai di kartu pengelola agar tidak diam-diam hilang dari jadwal.
- Blok yang pesertanya sudah tidak ada tidak ditampilkan, tetapi urutannya tetap
  tersimpan bila peserta itu muncul lagi.
- Bila belum ada urutan tersimpan, daftar memakai urutan bawaan: urutan aturan
  KU event, nama mata lomba, lalu putri sebelum putra.
- Penyusunan ulang urutan tidak mengubah komposisi babak, grup, lane, atau hasil
  lomba yang sudah ada; yang berubah hanya urutan tampil blok dan grup.
- Tidak ada perubahan pada BIB, pembayaran, atau aturan kategori itu sendiri.
