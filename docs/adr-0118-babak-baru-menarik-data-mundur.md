# ADR 0118: Babak yang baru diaktifkan menarik data babak sesudahnya mundur

## Status
Diterima.

## Konteks
Pemilik proyek menentukan: bila semifinal disetel Normal setelah eksekusi dilakukan dan final sudah terisi, data final harus mundur menjadi semifinal. Perlakuan yang sama berlaku untuk perempat final. Sebelumnya, mengaktifkan babak di tengah tangga tidak memindahkan apa pun; babak baru itu hanya terisi bila tahap sebelumnya dieksekusi ulang.

## Keputusan
- Saat pengaturan bagan disimpan, tangga babak lama dibandingkan dengan tangga baru. Babak yang baru masuk tangga dikenali sebagai babak sisipan.
- Untuk setiap babak sisipan, peserta babak sesudahnya dipindahkan mundur menjadi peserta babak sisipan (per gender, urutan heat lalu lane dipertahankan), dan heat babak sesudahnya dihapus. Bila beberapa babak disisipkan sekaligus, perpindahan berjalan berurutan dari babak sisipan paling awal, sehingga tiap babak bergeser mundur satu tahap.
- Heat tujuan baru dibuat berstatus menunggu, dipecah memakai orang-per-heat babak tujuan bila disetel, atau seluruh peserta dalam satu heat per gender bila belum disetel.
- Babak terakhir yang baru ditambahkan (tanpa babak sesudahnya) disusun langsung dari hasil tahap sebelumnya bila sudah ada yang finis.
- Perpindahan hanya terjadi pada perubahan pengaturan yang menyisipkan babak; menyimpan pengaturan tanpa penyisipan tidak mengubah data babak mana pun.

## Konsekuensi
- Mengaktifkan semifinal setelah final terbentuk langsung menampilkan mantan finalis sebagai peserta semifinal dan mengosongkan final untuk diisi ulang dari semifinal. Hal yang sama berlaku untuk perempat final.
- Hasil yang sempat tercatat di babak sesudahnya ikut terhapus bersama heat-nya, karena babak itu harus dilombakan ulang setelah babak sisipannya.
