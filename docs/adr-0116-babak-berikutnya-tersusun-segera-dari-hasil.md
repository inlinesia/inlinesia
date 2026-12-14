# ADR 0116: Babak berikutnya tersusun segera dari hasil yang sudah masuk

## Status
Diterima.

## Konteks
ADR 0111 membuat tahap berikutnya tersusun otomatis, tetapi hanya setelah seluruh heat tahap sebelumnya selesai untuk kategori dan mata lomba tersebut. Akibatnya panitia yang baru mengeksekusi satu heat melihat kolom babak berikutnya tetap kosong dan menganggap hasilnya tidak masuk ke babak selanjutnya. Tombol "Eksekusi heat" di bawah tiap heat juga tidak berguna karena modal keputusan atlet sudah mengirim formulir heat pada setiap pilihan.

## Keputusan
- Setiap eksekusi heat dari bagan menyusun ulang tahap berikutnya dari hasil yang sudah masuk (`advance` dari builder), selama tahap berikutnya belum mempunyai hasil apa pun. Atlet yang sudah lolos dari heat yang selesai langsung tampil di kolom babak berikutnya dan susunannya diperbarui pada eksekusi berikutnya.
- Bila tahap berikutnya sudah mulai dieksekusi (ada entry berstatus akhir), penyusunan ulang berhenti agar hasil tahap berikutnya tidak tertimpa.
- Gerbang kelengkapan menyeluruh (seluruh heat dan gender) untuk penyusunan tahap berikutnya dihapus dari jalur bagan.
- Tombol "Eksekusi heat" dihapus dari bagan; satu-satunya jalan submit adalah tombol keputusan di modal atlet.

## Konsekuensi
- Setelah heat pertama penyisihan dieksekusi, kolom perempat final/semifinal/final langsung terisi atlet yang lolos dari heat tersebut, dan terus terbarui sampai tahap sebelumnya lengkap.
- Susunan tahap berikutnya yang tampil di tengah jalan dapat berubah selama tahap sebelumnya masih berjalan; susunan final stabil begitu tahap sebelumnya selesai dan tahap berikutnya belum dieksekusi.
