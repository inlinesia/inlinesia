# ADR 0089: Sortir semua kolom dan matriks mata lomba di daftar peserta

## Status
Diterima.

## Konteks
Tabel daftar peserta hanya dapat disortir pada sebagian kolom untuk pemilik dan
admin, sedangkan peserta memakai urutan tetap. Kolom **Mata lomba** juga masih
menampilkan semua nomor lomba sebagai satu teks gabungan, sehingga sulit
dibandingkan antaratlet. Pemilik meminta setiap judul kolom memiliki sortir naik
dan turun, lebar kolom mengikuti isi terpanjang dengan rata kiri, dan setiap
nomor lomba menjadi subkolom dengan judul vertikal serta kotak centang.

## Keputusan
- Kolom **Nama** diganti menjadi **Nama lengkap** pada tabel pemilik/admin dan
  tabel peserta.
- Semua kolom data pada tabel pemilik/admin dapat disortir naik atau turun:
  nomor, BIB, nama lengkap, nama panggilan, email, NIK/paspor, tanggal lahir,
  gender, asal daerah, kontak, wali, klub, KU, mata lomba, tahun lahir,
  pembayaran, status, dan biaya. Kolom **Aksi** tidak disortir karena tidak
  berisi data.
- Tabel peserta juga mendapat sortir untuk semua kolom yang ditampilkan: BIB,
  nama lengkap, gender, KU, mata lomba, dan klub. Kolom pribadi yang tidak
  ditampilkan tetap tidak boleh dipakai sebagai kunci sortir.
- Setiap subkolom mata lomba dapat disortir sendiri berdasarkan apakah atlet
  mengikuti lomba tersebut.
- Kolom **Mata lomba** dipecah menjadi satu subkolom per nomor lomba. Daftar
  nomor lomba diambil dari daftar lomba event ditambah pilihan lomba yang sudah
  dipakai atlet, lalu diurutkan sesuai urutan event.
- Judul subkolom ditulis vertikal 90 derajat. Setiap sel di bawahnya memakai
  kotak centang yang tercentang bila atlet mengikuti lomba tersebut. Kotak hanya
  menampilkan keadaan, bukan kontrol ubah.
- Tabel memakai lebar mengikuti isi terpanjang, rata kiri untuk kolom teks, dan
  pembungkus yang dapat digeser mendatar bila melebihi layar. Kolom centang dan
  judul vertikal diletakkan di tengah.
- Nama lengkap tidak lagi dipotong dengan elipsis agar lebar kolom benar-benar
  mengikuti kalimat terpanjang.

## Konsekuensi
- Tabel dengan banyak nomor lomba menjadi lebih lebar dan dapat digeser
  mendatar di layar kecil.
- Saat pengelompokan KU aktif, sortir tetap berlaku di dalam masing-masing KU;
  urutan KU ditulis lebih dahulu.
- Sortir nama lomba menempatkan atlet yang tidak mengikuti lomba lebih dulu pada
  arah naik, dan atlet yang mengikuti lomba lebih dulu pada arah turun.
- Halaman **Export PDF** tidak diubah: kontrol sortir dan subkolom centang hanya
  ada pada tabel daftar peserta interaktif.
- Tidak ada perubahan rute, skema database, BIB, atau susunan babak.
