# ADR 0094: Hapus halaman Atur Grup/Babak

## Status
Diterima.

## Konteks
Halaman **Atur Grup/Babak** adalah tempat lama untuk menyusun aturan babak,
membuat grup, merilis susunan, dan menarik rilis. Pemilik ingin menggantinya
dengan sistem baru, sehingga tombol dan halaman lama harus dihapus lebih dulu
agar tidak ada dua alur yang saling bertabrakan.

## Keputusan
- Tautan **Atur Grup/Babak** dihapus dari kartu event di dasbor pemilik/admin,
  dari halaman Atur KU, dan dari halaman Hari lomba.
- Rute `owner.events.race.format`, `owner.events.race.format.update`,
  `owner.events.race.release`, dan `owner.events.race.unrelease` dihapus.
- `EventRaceFormatController` dan tampilan
  `resources/views/verified/events/race/format.blade.php` dihapus.
- Halaman **Hari lomba**, halaman **Urutan lomba**, dan seluruh rute untuk
  menyiapkan grup, menyimpan hasil, mempostponing atlet, serta maju tahap tetap
  dipertahankan.
- Model, service, dan tabel perlombaan yang sudah ada tidak dihapus karena
  masih dipakai halaman hari lomba dan akan menjadi dasar sistem baru.
- Tes khusus halaman format, penyimpanan aturan lewat form, dan rilis lewat
  halaman itu dipangkas. Tes pembagian babak, hasil, klasemen, gender, dan
  halaman hari lomba tetap dipertahankan.

## Konsekuensi
- Belum ada antarmuka untuk menyusun aturan babak atau merilis susunan baru
  sampai sistem pengganti dibuat.
- Susunan grup dan babak yang sudah pernah dibuat tetap dapat dilihat dan
  dijalankan di halaman Hari lomba serta Urutan lomba.
- Tidak ada data lomba yang dihapus; yang dihapus hanya halaman dan rutenya.
- Peta proyek dan dokumentasi rute diperbarui agar tidak lagi menyebut
  controller atau halaman yang sudah tidak ada.
