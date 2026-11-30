# ADR 0069: Notifikasi pengajuan event tidak boleh menggagalkan submit

## Status
Diterima.

## Konteks
Saat tombol kirim pengajuan event ditekan, `PublicEventApplicationController@store` mengirim `EventSubmittedNotification` ke admin. Jika SMTP produksi gagal (535 / autentikasi ditolak), exception dari channel mail merambat naik dan halaman kembali 500, padahal event sudah tersimpan.

## Keputusan
- Pengiriman notifikasi ke admin dipindahkan ke helper `notifyAdmins()`.
- Setiap `$admin->notify(...)` dibungkus `try/catch (Throwable)` dan `report($exception)`.
- Helper dipakai baik saat pengajuan baru maupun saat penyuntingan pengajuan oleh non-admin.
- Redirect tetap mengarah ke `guest.dashboard` dengan pesan sukses, terlepas dari kondisi email.
- Tes ditambahkan dengan mailer yang sengaja melempar exception untuk memastikan submit tetap berhasil.

## Konsekuensi
- Kegagalan email hanya tercatat di log; tidak ada 500 pada form pengajuan.
- Notifikasi database tetap dikirim lebih dulu sebelum channel mail.
- Tidak ada perubahan pada validasi, data event, atau alur persetujuan admin.
