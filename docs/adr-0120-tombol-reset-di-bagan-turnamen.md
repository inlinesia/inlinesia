# ADR 0120: Tombol reset susunan dan hasil di bagan turnamen

## Status
Diterima.

## Konteks
Endpoint reset susunan perlombaan (`owner.events.race.heats.reset`) sudah ada dan terpakai dari sisi server, tetapi tidak ada tombolnya di halaman bagan turnamen. Pengelola yang ingin mengulang dari awal harus mencari jalan lain, padahal bagan adalah halaman eksekusi utama.

## Keputusan
- Toolbar bagan untuk pengelola mendapat tombol "Reset Susunan dan Hasil" (gaya bahaya) di samping Simpan pengaturan.
- Tombol mengirim formulir DELETE ke endpoint reset yang sudah ada untuk kategori dan mata lomba yang sedang dibuka, didahului dialog konfirmasi browser yang menjelaskan bahwa seluruh hasil terhapus permanen sedangkan pengaturan babak tetap tersimpan.
- Reset menghapus seluruh grup, heat, dan entry pada kategori + mata lomba tersebut melalui `RaceHeatBuilder::resetArrangement` yang sudah ada; pengaturan perlombaan dan bagan tidak diubah.
- Peserta tidak melihat tombol reset.

## Konsekuensi
- Setelah reset, membuka kembali bagan yang sudah dirilis menyusun ulang heat penyisihan otomatis dari pengaturan yang tersimpan, siap dieksekusi dari awal.
- Reset bersifat permanen terhadap hasil yang sudah dieksekusi; konfirmasi di tombol adalah satu-satunya pagar sebelum penghapusan.
