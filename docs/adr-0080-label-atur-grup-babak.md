# ADR 0080: Label halaman perlombaan menjadi Atur Grup/Babak

## Status
Diterima.

## Konteks
Pemilik mengganti sebagian label "Atur perlombaan" menjadi "Atur Grup/Babak" karena halaman tersebut memang mengatur grup dan babak, bukan istilah umum perlombaan. Beberapa tautan dan judul halaman masih memakai label lama.

## Keputusan
- Judul dokumen dan `h1` halaman `verified.events.race.format` menjadi **Atur Grup/Babak**.
- Tautan ke halaman tersebut di dasbor pemilik dan halaman hari lomba memakai label **Atur Grup/Babak**.
- Kalimat di halaman hari lomba yang menyebut "halaman atur perlombaan" diubah menjadi "halaman atur grup".
- Komentar CSS yang menyebut halaman atur perlombaan ikut diperbarui.
- Tes format memastikan label baru tampil dan label lama tidak muncul.
- Istilah domain seperti "aturan perlombaan", "hasil perlombaan", dan URL `/perlombaan` tidak diubah.

## Konsekuensi
- Label navigasi dan judul halaman konsisten dengan istilah grup/babak.
- Tidak ada perubahan rute, izin, atau perilaku halaman.
- Tautan lama tetap berfungsi karena path rute tidak berubah.
