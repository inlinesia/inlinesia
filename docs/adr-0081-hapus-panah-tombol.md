# ADR 0081: Hapus Panah pada Tombol dan Rapikan Tautan Tanpa CSS

## Status
Diterima.

## Konteks
Banyak tombol dan tautan aksi menambahkan glyph panah (`←`, `→`, `↗`, dan sejenisnya) setelah teks. Pemilik meminta semua kontrol interaktif cukup berisi teks agar tampilan lebih bersih dan konsisten. Di halaman cetak sertifikat juga ditemukan tautan kembali yang masih memakai warna biru bawaan browser karena tidak memiliki CSS sendiri.

## Keputusan
- Menghapus glyph panah dari seluruh isi `<a>` dan `<button>` di `resources/views`, termasuk panah dekoratif di dalam span.
- Panah pada pagination aktif maupun nonaktif dihapus; teks menjadi `Prev` dan `Next`.
- Indikator arah sort tabel tidak lagi memakai glyph panah. Arah sort tetap tersedia lewat atribut `title`/`aria-label`, sedangkan kolom aktif tetap dibedakan dengan kelas `is-active`.
- Panah yang berada di luar kontrol interaktif, seperti ikon kartu statistik, ikon layanan, dan teks petunjuk, tidak diubah.
- Tautan kembali pada keadaan kosong halaman cetak sertifikat diberi kelas `certificate-empty-link` dan gaya yang sesuai dengan halaman cetak.
- Tidak mengubah rute, nama route, izin, atau perilaku tombol.

## Konsekuensi
- Tombol dan tautan aksi kini hanya menampilkan teks.
- Arah sort tidak lagi terlihat sebagai glyph, tetapi masih dapat diketahui lewat tooltip dan pembaca layar.
- Halaman cetak sertifikat tidak lagi menampilkan tautan biru bawaan browser.
- Build aset perlu diperbarui karena `certificate.css` berubah.
