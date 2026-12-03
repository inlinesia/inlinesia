# ADR 0079: Stiker sepatu roda sebagai latar tipis pada kartu

## Status
Diterima.

## Konteks
Tema Ceria sebelumnya memakai emoji sebagai stiker di beberapa kartu halaman publik dan hanya aktif lewat `body.ceria-sticker-page`. Pemilik ingin nuansa sepatu roda yang lebih konsisten di setiap halaman, berupa ilustrasi tipis di latar kartu agar tidak mengganggu teks.

## Keputusan
- Menambahkan empat ilustrasi garis SVG di `public/images/stickers/`: `roller-skate.svg`, `helmet.svg`, `glove.svg`, dan `wheel.svg`.
- Watermark dipasang lewat pseudo-element `::before` pada kelompok kartu yang sudah punya `position: relative`.
- Kartu diberi `isolation: isolate`, lalu pseudo-element memakai `z-index: -1`, `inset: 0`, `pointer-events: none`, dan `opacity: 0.09` agar berada di atas warna kartu tetapi di bawah seluruh konten.
- Posisi gambar di sudut kanan atas dan kiri bawah, dengan ukuran responsif `clamp()`.
- Kombinasi stiker dibedakan per jenis kartu: kartu acara, formulir/akun, tabel/daftar, dan statistik/keuangan. Kartu acara memakai variasi `nth-child` agar tidak monoton.
- Watermark disembunyikan saat mencetak.
- Stiker emoji lama pada kartu dihapus; sparkle pada `public-hero-art` dipertahankan.

## Konsekuensi
- Setiap halaman yang memiliki kartu umum mendapat aksen sepatu roda yang halus.
- Teks, tautan, dan tombol tetap berada di atas watermark dan tidak terhalang.
- Tidak ada perubahan data, rute, izin, atau komponen Blade.
- Aset SVG baru disajikan langsung dari `public/images/stickers/`, tidak perlu diimpor ke bundle Vite.
