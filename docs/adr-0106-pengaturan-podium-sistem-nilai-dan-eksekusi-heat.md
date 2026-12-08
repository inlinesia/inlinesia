# ADR 0106: Pengaturan Podium, Sistem Nilai, Eksekusi Heat, dan Babak Dilewati Bersih

## Status
Diterima.

## Konteks
Pemilik meminta kelima tahap pada bagan (Penyisihan, Perempat Final, Semifinal, Final, Podium) punya pengaturan mode `normal`, `skip`, dan `podium`, serta jumlah orang per heat dan lolos. Pemilik juga meminta sistem nilai tiga pilihan: sistem gugur, sistem poin, dan sistem timer; tombol eksekusi per atlet/heat dengan hasil sungguhan; piramid harus melipat kursi secara benar; dan babak dilewati harus menyembunyikan heat, bukan hanya membuatnya transparan. Permintaan ini memperbarui ADR 0105 yang membuang pengaturan podium.

## Keputusan
- Kartu Podium menampilkan dropdown **Mode**, **Orang/heat**, dan **Lolos**. Pilihannya disimpan pada `bracket_config.podium`. Pada podium tidak ada babak setelahnya; angka per heat/lolos hanya disimpan, tidak membuat babak baru.
- Kartu semua babak memakai form eksternal `bracket-settings-form`. Input di tiap kartu dihubungkan dengan `form="bracket-settings-form"`, dan form eksekusi per heat tidak berada di dalam form pengaturan.
- Babak `mode=skip` tidak menghasilkan kotak heat. Renderer tidak membuat placeholder kosong untuk kolom yang dilewati. Keadaan `is-skipped` hanya mempengaruhi kartu pengaturan, bukan menampilkan heat transparan.
- Sistem nilai `scoring_system` memakai tiga nilai:
  - `qualification` = **Sistem gugur**;
  - `points` = **Sistem poin**;
  - `timer` = **Sistem timer**.
- Mode `podium`, jika dipilih pada satu babak, menghentikan pemasukan babak berikutnya pada proyeksi dan `stageLadder` sesuai babak tersebut. Babak saat ini tetap dijalankan; Podium menampilkan hasilnya. Kolom yang dilewati tidak menyiapkan heat kosong.
- Tombol **Eksekusi heat** muncul untuk pengelola bila sistem nilai sudah dipilih dan heat asli sudah tersusun. Setiap baris peserta punya status (Finis, Tidak muncul, DNF, DSQ), posisi, dan tambahan waktu pada sistem timer. Route `PATCH .../perlombaan/bagan/heat/{heat}` menyimpan hasil sungguhan melalui `executeHeat`, memakai transaksi, `place`, `time_ms`, `points`, `is_qualified`, dan `syncHeatStatus`, serta membersihkan cache juara.
- **Sistem gugur:** hasil per heat menyimpan posisi; kualifikasi lintas heat dihitung dari akumulasi poin posisi. Atlet yang memenuhi kuota `advance` per heat ditandai lolos, dan `RaceHeatBuilder::advance` memilih peserta dengan peringkat terbaik.
- **Sistem poin:** `points = jumlah_lane - posisi + 1`; kualifikasi lintas heat diurutkan dari total poin tertinggi, lalu posisi dan waktu. Siapa yang berhak lolos ditandai `is_qualified` sesuai kuota `advance × jumlah_heat`.
- **Sistem timer:** waktu `mm:ss.ddd` di-parse ke `time_ms`. Posisi per heat diisi otomatis dari waktu tercepat; siapa yang berhak lolos diurutkan dari `time_ms` terkecil. Waktu tercepat per heat tidak mengarang data; panitia mengisi waktu hasil sungguhan.
- Pengaturan `per_heat` tiap babak dihubungkan ke `RaceHeatBuilder`. `advance` menentukan kuota lolos per heat. Kursi babak berikutnya = `jumlah_heat × advance`, disesuaikan pada heat yang singkat; contoh 3 heat × 2 = 6 atau 3 heat × 3 = 9 kotak. `advance` selalu dibatasi maksimal `per_heat`.
- Penyisihan babak `qualification`, `perempatfinal`, `semi_final`, dan `final`, serta penyisihan `perempatfinal`, menerima eksekusi. Babak `perempatfinal` ditambahkan ke `EventRaceDayController::advance`, dan `RaceHeatBuilder::fieldSizeFor` memperhitungkan kursi Perempat Final.
- Podium dihitung dari hasil final; bila format berhenti lebih awal lewat `mode=podium`, hasil babak yang menentukan dipakai sebagai fallback. Podium tetap memuat posisi kosong sampai hasil ada.
- Angka legacy `semi_finalists`, `finalists`, `qualify_count`, `runners_per_heat`, dan `stages` disinkronkan saat pengaturan bagan disimpan supaya mesin hari lomba dan bagan tidak berbeda.

## Konsekuensi
- Ruang di setiap kartu bertambah, tetapi pengaturan tidak lagi dipindahkan ke kartu terpisah yang memakan tempat.
- Kolom dilewati benar-benar kosong; tidak ada kotak `KOSONG`, `Tidak dipakai`, atau `Menunggu peserta` yang hanya di-`opacity` rendah.
- Data pendaftaran, KU, mata lomba, gender, dan hasil heat lain tidak diubah. Pengaturan hanya menyentuh `event_category_race_settings`, hasil eksekusi menyentuh `event_race_entries`, dan `RaceHeatBuilder` membaca konfigurasi tersimpan.
- Sistem timer memakai kolom `time_ms` yang sudah ada; tidak ada migrasi baru untuk permintaan ini.
- ADR 0105 tetap berlaku untuk tema Ceria, tetapi bagian yang menghapus pengaturan podium diganti ADR ini. ADR 0103/0104 tetap berlaku, dengan penambahan Podium dan sistem nilai sebagai permintaan terbaru.
