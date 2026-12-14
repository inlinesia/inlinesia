# ADR 0122: Pengaturan bagan tersimpan otomatis tanpa tombol Simpan pengaturan

## Status
Diterima.

## Konteks
Pemilik proyek meminta tombol "Simpan pengaturan" dihapus: perubahan pengaturan seharusnya tersimpan otomatis segera setelah diubah, misalnya mengganti sistem nilai (gugur/poin/timer) atau mode babak (normal/dilewati/langsung podium). Pemilik juga menegaskan field eksekusi lain tidak boleh tampil bila sistem yang aktif berbeda — gugur tidak menampilkan poin/timer, poin tidak menampilkan urutan finis/timer, dan timer hanya menampilkan waktu.

## Keputusan
- Tombol "Simpan pengaturan" dihapus dari toolbar bagan. Formulir pengaturan yang sudah ada kini terkirim otomatis (script inline khusus pengelola) setiap kali field pengaturannya berubah: dropdown sistem nilai, dropdown mode tiap babak, isian orang-per-heat, dan isian yang lolos. Halaman dimuat ulang setelah tersimpan sehingga seluruh tampilan mengikuti pengaturan terbaru.
- Field modal keputusan mengikuti sistem aktif secara server: Urutan Finis hanya untuk sistem gugur, Poin hanya untuk sistem poin, Waktu Finis hanya untuk sistem timer.
- Aturan CSS `.bracket-dialog-field[hidden] { display: none !important; }` ditambahkan karena `display: grid` pada field modal sebelumnya mengalahkan atribut `hidden`, sehingga field sistem lain tetap terlihat.

## Konsekuensi
- Panitia tidak perlu lagi menekan tombol simpan terpisah; mengubah sistem atau mode langsung menerapkan dan menyimpannya, termasuk efek samping penyusunan/mundur babak yang sudah ada.
- Isian angka (orang-per-heat/lolos) tersimpan saat field kehilangan fokus atau ditekan Enter, mengikuti perilaku event `change` pada input angka.
