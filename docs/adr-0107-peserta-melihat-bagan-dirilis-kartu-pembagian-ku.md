# ADR 0107: Tombol Lihat Bagan Turnamen untuk Peserta pada Kartu Pembagian KU

## Status
Diterima.

## Konteks
Pada kartu **Pembagian KU**, tautan **Bagan Turnamen** hanya dirender di dalam `@if ($canManage)`. Karena itu peserta tidak melihat **Lihat Bagan Turnamen**, meskipun pemilik event atau admin sudah menyimpan `bracket_released_at` untuk KU + mata lomba + gender yang sama. Role peserta masih bisa membuka halaman bagan hanya bila `EventCategoryRaceSetting::isBracketReleased()`, tetapi tidak ada tautannya di kartu pembagian.

## Keputusan
- Branch peserta (`@else` ketika `$canManage` false) mendapat `@elseif` di setiap item:
  - item punya `race` yang tidak kosong;
  - `$event->releasedBracketFor($item['category'], [$item['race']])` mengembalikan setting rilis.
- Tautan memakai route `owner.events.race.bracket` dengan `kategori`, `mata_lomba`, dan `gender` dari item kartu pembagian.
- Label untuk peserta adalah **Lihat Bagan Turnamen**. Label pengelola tetap **Bagan Turnamen**.
- `Event::releasedBracketFor()` tetap mencocokkan `isBracketReleased`, KU, dan mata lomba; item tanpa mata lomba tidak mendapat tautan.
- Gender hanya memilih isi bagan, bukan syarat rilis. Rilis tetap per KU + mata lomba.
- Field rendering tidak diubah; hanya branch tampilan untuk peserta ditambahkan.

## Konsekuensi
- Peserta yang tergabung di baris KU + mata lomba + gender melihat tautan begitu pemilik event/admin menyimpan rilis bagan.
- Peserta tidak melihat tautan sebelum `bracket_released_at` disetel atau setelah rilis ditarik.
- Peserta tetap memakai `@section` read-only; controller tetap menolak akses ke halaman bagan yang belum dirilis.
- Tidak ada perubahan pada rilis, pengaturan babak, data babak, atau hasil lomba.
