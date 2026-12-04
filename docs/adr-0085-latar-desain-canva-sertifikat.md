# ADR 0085: Menggunakan Desain Canva sebagai Latar Sertifikat

## Status
Diterima.

## Konteks
Admin ingin memilih desain sertifikat yang beragam dan menarik tanpa membuat field Autofill di Canva. Integrasi Brand Template Autofill sebelumnya tidak menyediakan latar yang langsung dapat dipakai pada cetakan Inlinesia.

## Keputusan
- Menyediakan pustaka latar sertifikat yang dapat diisi dengan desain Canva berformat PNG atau JPG.
- Menyimpan file latar pada public storage dan metadata nama serta orientasi di database.
- Menampilkan thumbnail pilihan pada halaman cetak, memperbarui satu preview, lalu mencetak data peserta di atas latar yang dipilih.
- Menggunakan orientasi latar untuk menentukan ukuran halaman A4; tema bawaan tetap tersedia bila latar Canva tidak dipilih.

## Konsekuensi
- Admin dapat memakai banyak desain Canva tanpa menghubungkan Canva REST API atau membuat field Autofill.
- Desain yang diunggah sebaiknya menyisakan area kosong bagi data peserta dan dibatasi maksimal 10 MB dalam format PNG/JPG.
- Integrasi Canva Autofill tetap opsional dan belum digunakan untuk membuat atau mengekspor sertifikat pada alur ini.
