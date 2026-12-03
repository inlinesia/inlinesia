# ADR 0083: Preview Kecil pada Pilihan Tema Sertifikat

## Status
Diterima.

## Konteks
Pilihan tema sertifikat sebelumnya memakai swatch warna/garis abstrak, sehingga admin sulit membayangkan hasil akhir sebelum mencetak. Pemilik meminta preview kecil yang menampilkan contoh sertifikat pada setiap pilihan tema.

## Keputusan
- Mengganti swatch abstrak dengan thumbnail sertifikat mini.
- Setiap preview menampilkan elemen contoh: logo `INLINESIA`, judul `SERTIFIKAT`, garis nama, `Nama Atlet`, kategori/klub, dan garis tanda tangan.
- Preview memakai variasi CSS yang sama dengan tema cetak: klasik, emas, dan modern.
- Preview diberi `aria-hidden="true"` karena label dan deskripsi tema sudah dibaca pembaca layar.
- Tes memastikan ketiga preview tampil di formulir pilih peserta.

## Konsekuensi
- Admin dapat membandingkan tampilan tema secara visual sebelum mencetak.
- Tidak ada perubahan data atau perilaku cetak.
- Build CSS sertifikat perlu diperbarui dan disalin ke produksi.
- Preview bukan hasil render penuh; detail akhir tetap mengikuti ukuran kertas dan isi data peserta.