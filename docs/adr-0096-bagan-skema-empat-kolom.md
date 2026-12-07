# ADR 0096: Bagan skema empat kolom

## Status
Diterima.

## Konteks
Halaman skema grup dan babak sudah menampilkan ringkasan setting, tetapi bagan
masih berupa pohon biner umum yang dihitung dari jumlah peserta. Pemilik
meminta bagan yang lebih mudah dibaca: nama babak dalam kotak, lalu kolom
semifinal, final, dan juara ke arah kanan.

## Keputusan
- Judul setiap kolom bagan ditampilkan dalam kotak.
- Bagan memakai empat kolom tetap: **Babak 1**, **Semifinal**, **Final**, dan
  **Juara**.
- Kolom Babak 1 berisi kotak per race/grup. Setiap kotak memuat nama peserta
  sebanyak kapasitas satu race, dan ukuran race mengikuti setting
  `runners_per_heat`.
- Kolom Semifinal berisi satu kotak per kursi semifinal. Bila format tidak
  memakai semifinal, kolom tetap tampil sebagai kotak bertanda
  **Tidak dipakai**.
- Kolom Final berisi satu kotak per kursi final. Bila format tidak memakai
  final, kolom ditandai **Tidak dipakai**.
- Kolom Juara berisi kotak Juara 1 sampai sebanyak `champion_count`.
- Setiap kolom menampilkan jumlah kotak dan keterangan kursinya, misalnya
  jumlah grup, peserta per grup, atau lolos per grup.
- Nama peserta pada babak pertama diurutkan dari data pendaftaran yang masuk.

## Konsekuensi
- Bagan mengikuti setting angka secara langsung, bukan sekadar jumlah peserta.
- Tahap yang tidak dipakai tetap terlihat sebagai kolom kosong bergaris
  putus-putus supaya alur empat tahap konsisten.
- Bila jumlah peserta atau kursi sangat banyak, kolom dapat digeser mendatar;
  kotak per tahap dibatasi delapan yang tampil dengan ringkasan sisanya.
- Tidak ada perubahan pada penyimpanan setting, data grup, atau babak yang
  sudah tersusun.
