<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;

/**
 * Menyusun urutan blok perlombaan untuk hari lomba.
 *
 * Satu blok adalah kombinasi KU + gender + mata lomba. Blok hanya dihitung
 * dari peserta yang pembayarannya sudah terkonfirmasi dan pendaftarannya tidak
 * dibatalkan, lalu urutannya disimpan di event. Blok baru yang belum pernah
 * disimpan diletakkan setelah blok lama supaya urutan yang sudah disusun
 * panitia tidak berubah hanya karena ada peserta baru.
 */
class RaceDaySchedule
{
    /**
     * Kunci stabil untuk satu blok. Unit separator dipakai supaya nama KU
     * atau mata lomba yang mengandung tanda baca lain tidak bertabrakan.
     */
    public static function key(string $category, ?string $gender, string $race): string
    {
        return $category."\x1f".($gender ?? '')."\x1f".$race;
    }

    /**
     * Daftar blok yang tampil di halaman peserta, sudah mengikuti urutan
     * tersimpan dan dilengkapi blok baru di bagian akhir.
     *
     * @return list<array{key: string, category: string, gender: string, gender_label: string, race: string, race_label: string, count: int}>
     */
    public function entries(Event $event): array
    {
        $counts = $this->counts($event);
        $ordered = [];

        foreach ($this->savedOrder($event) as $key) {
            if (! isset($counts[$key])) {
                continue;
            }

            $ordered[$key] = $counts[$key];
            unset($counts[$key]);
        }

        $categoryOrder = [];
        foreach ($event->category_rules ?? [] as $index => $rule) {
            $categoryOrder[(string) ($rule['name'] ?? '')] = $index;
        }

        uasort($counts, function (array $left, array $right) use ($categoryOrder): int {
            return [
                $categoryOrder[$left['category']] ?? PHP_INT_MAX,
                $left['category'],
                $left['race'],
                $this->genderRank($left['gender']),
            ] <=> [
                $categoryOrder[$right['category']] ?? PHP_INT_MAX,
                $right['category'],
                $right['race'],
                $this->genderRank($right['gender']),
            ];
        });

        return array_values($ordered + $counts);
    }

    /**
     * Posisi setiap blok untuk dipakai halaman urutan lomba.
     *
     * @return array<string, int>
     */
    public function positions(Event $event): array
    {
        $positions = [];

        foreach ($this->entries($event) as $position => $entry) {
            $positions[$entry['key']] = $position;
        }

        return $positions;
    }

    /**
     * Simpan urutan pilihan panitia. Hanya bentuk blok yang dikenal yang
     * disimpan supaya data dari form tidak masuk mentah ke event.
     *
     * @param  list<array{category: string, gender: string, race: string}>  $items
     */
    public function save(Event $event, array $items): void
    {
        $event->update([
            'race_order' => array_map(static fn (array $item): array => [
                'category' => $item['category'],
                'gender' => $item['gender'],
                'race' => $item['race'],
            ], $items),
        ]);
    }

    /**
     * @return array<string, array{key: string, category: string, gender: string, gender_label: string, race: string, race_label: string, count: int}>
     */
    private function counts(Event $event): array
    {
        $counts = [];

        $event->registrations()
            ->where('payment_status', 'paid')
            ->where(function ($query): void {
                $query->whereNull('cancellation_status')
                    ->orWhere('cancellation_status', '!=', 'approved');
            })
            ->whereNotNull('category')
            ->orderBy('id')
            ->get(['category', 'gender', 'races'])
            ->each(function (EventRegistration $registration) use (&$counts): void {
                $category = trim((string) $registration->category);
                if ($category === '') {
                    return;
                }

                $gender = $this->normalizeGender($registration->gender);
                $races = array_values(array_unique(array_filter(
                    array_map(static fn ($race): string => trim((string) $race), $registration->races ?? []),
                    static fn (string $race): bool => $race !== '',
                )));

                if ($races === []) {
                    $races = [''];
                }

                foreach ($races as $race) {
                    $key = self::key($category, $gender, $race);
                    $counts[$key] ??= [
                        'key' => $key,
                        'category' => $category,
                        'gender' => $gender,
                        'gender_label' => $this->genderLabel($gender, $category),
                        'race' => $race,
                        'race_label' => $race !== '' ? $race : 'Tanpa mata lomba',
                        'count' => 0,
                    ];
                    $counts[$key]['count']++;
                }
            });

        return $counts;
    }

    /**
     * @return list<string>
     */
    private function savedOrder(Event $event): array
    {
        return collect($event->race_order ?? [])
            ->filter(fn ($item): bool => is_array($item)
                && isset($item['category'], $item['race'])
                && array_key_exists('gender', $item))
            ->map(fn (array $item): string => self::key(
                (string) $item['category'],
                (string) $item['gender'],
                (string) $item['race'],
            ))
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeGender(?string $gender): string
    {
        return match ((string) $gender) {
            'male', 'female' => (string) $gender,
            default => '',
        };
    }

    /**
     * Label gender hanya ditambahkan kalau nama KU belum memuatnya, supaya
     * "Junior Putra" tidak menjadi "Junior Putra Putra".
     */
    private function genderLabel(string $gender, string $category): string
    {
        $label = match ($gender) {
            'male' => 'Putra',
            'female' => 'Putri',
            default => 'Campuran',
        };

        return str_contains(mb_strtolower($category), mb_strtolower($label)) ? '' : $label;
    }

    private function genderRank(string $gender): int
    {
        return match ($gender) {
            'female' => 0,
            'male' => 1,
            default => 2,
        };
    }
}
