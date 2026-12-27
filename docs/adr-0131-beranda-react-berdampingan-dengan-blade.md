# ADR 0131: Beranda React Berdampingan dengan Blade

## Status
Diterima.

## Konteks
Pemilik ingin menyiapkan halaman React sebagai pembanding sebelum memutuskan migrasi dari Blade. Halaman Blade harus tetap menjadi versi utama dan fungsionalitasnya tidak boleh terganggu.

## Keputusan
- Sediakan rute React beranda terpisah yang memakai komponen React di `resources/js/react`.
- Gunakan data, tautan, autentikasi, dan endpoint Laravel yang sama dengan beranda Blade.
- Tambahkan tombol “Halaman baru” pada beranda Blade untuk membuka versi React.
- Pertahankan styling dan identitas visual yang telah dipakai Inlinesia.

## Konsekuensi
Beranda React dapat diuji berdampingan tanpa mengganti rute Blade. Halaman Blade lain belum memiliki pasangan React; penambahan berikutnya dapat dilakukan per kelompok halaman setelah ditinjau.
