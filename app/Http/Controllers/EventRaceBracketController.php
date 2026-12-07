<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use App\Models\EventRaceEntry;
use App\Models\EventRegistration;
use App\Services\RaceHeatBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class EventRaceBracketController extends Controller
{
    public function __construct(private readonly RaceHeatBuilder $heats) {}

    /** Halaman bagan turnamen: penyisihan → perempat final → semifinal → final → juara. */
    public function show(Request $request, Event $event): View
    {
        $isAdmin = $request->user()->role === 'admin';
        $canManage = ! $isAdmin
            && $event->submitted_by === $request->user()->id
            && $event->status === 'approved';
        abort_unless($isAdmin || $canManage, 403);

        $categories = $this->categories($event);
        abort_if($categories === [], 404, 'Belum ada kategori yang bisa dilombakan.');

        $category = $request->query('kategori');
        $category = is_string($category) && in_array($category, $categories, true)
            ? $category : $categories[0];

        $races = $event->racesForCategory($category);
        abort_if($races === [], 404, 'Kategori ini belum punya mata lomba.');

        $race = $request->query('mata_lomba');
        $race = is_string($race) && in_array($race, $races, true)
            ? $race : $races[0];

        $setting = $event->raceSettingFor($category, $race);
        $athletes = $this->athletes($event, $category, $race);
        $winners = $this->stageWinners($event, $category, $race, $setting);

        return view('verified.events.race.bracket', [
            'isAdmin' => $isAdmin,
            'event' => $event,
            'categories' => $categories,
            'races' => $races,
            'category' => $category,
            'race' => $race,
            'setting' => $setting,
            'athletes' => $athletes,
            'winners' => $winners,
            'stages' => $this->stages($setting, $athletes->count()),
        ]);
    }

    /**
     * Seluruh atlet yang sudah masuk KU dan mata lomba ini, memakai aturan
     * yang sama dengan penyusun babak: diterima panitia, sudah membayar
     * (kecuali event gratis), dan pendaftarannya tidak dibatalkan.
     *
     * @return Collection<int, array{bib: ?string, name: string}>
     */
    private function athletes(Event $event, string $category, string $race): Collection
    {
        return $this->heats->entrantsFor($event, $category, $race)
            // BIB kosong diletakkan di akhir; BIB diurutkan natural supaya
            // nomor 2 tampil sebelum nomor 10.
            ->sort(function (EventRegistration $left, EventRegistration $right): int {
                $leftBib = trim((string) $left->bib_number);
                $rightBib = trim((string) $right->bib_number);

                if ($leftBib === '' || $rightBib === '') {
                    if ($leftBib !== $rightBib) {
                        return $leftBib === '' ? 1 : -1;
                    }
                } else {
                    $natural = strnatcasecmp($leftBib, $rightBib);

                    if ($natural !== 0) {
                        return $natural;
                    }
                }

                return strcasecmp((string) $left->participant_name, (string) $right->participant_name);
            })
            ->map(fn (EventRegistration $registration): array => [
                'bib' => $this->bib($registration->bib_number),
                'name' => (string) $registration->participant_name,
            ])
            ->values();
    }

    /**
     * Isi kolom setelah penyisihan. Kolom tetap kosong sampai babak yang
     * bersangkutan punya atlet dengan status finis; juara diambil dari
     * sejumlah champion_count posisi teratas final.
     *
     * @return array<string, Collection<int, array{bib: ?string, name: string, place: ?int}>>
     */
    private function stageWinners(Event $event, string $category, string $race, EventCategoryRaceSetting $setting): array
    {
        $heats = $event->raceHeats()
            ->where('category', $category)
            ->where('race', $race)
            ->whereIn('stage', ['qualification', 'perempatfinal', 'semi_final', 'final'])
            ->with([
                'entries' => fn ($query) => $query
                    ->where('status', EventRaceEntry::STATUS_FINISHED)
                    ->orderBy('place'),
                'entries.registration:id,participant_name,bib_number',
            ])
            ->get()
            ->groupBy('stage');

        $finished = fn (string $stage): Collection => $heats->get($stage, collect())
            ->flatMap(fn ($heat) => $heat->entries)
            ->sortBy(fn (EventRaceEntry $entry): array => [(int) ($entry->place ?? PHP_INT_MAX), (int) $entry->id])
            ->map(fn (EventRaceEntry $entry): array => [
                'bib' => $this->bib($entry->registration?->bib_number),
                'name' => (string) ($entry->registration?->participant_name ?? 'Peserta'),
                'place' => $entry->place,
            ])
            ->unique(fn (array $row): string => $row['name'].'|'.($row['bib'] ?? ''))
            ->values();

        $finalists = $finished('final');

        return [
            'perempat-final' => $finished('perempatfinal'),
            'semifinal' => $finished('semi_final'),
            'final' => $finalists,
            'juara' => $finalists->take(max(1, (int) $setting->champion_count))->values(),
        ];
    }

    /**
     * Kolom bagan selalu lengkap lima tahap. Tahap yang tidak dipakai format
     * tetap tampil kosong bergaris putus-putus supaya alurnya konsisten.
     *
     * @return array<int, array{key: string, label: string, subtitle: string, unused: bool}>
     */
    private function stages(EventCategoryRaceSetting $setting, int $athleteCount): array
    {
        $hasQuarterFinal = in_array('perempatfinal', $setting->stageLadder(), true);
        $hasSemiFinal = $setting->hasSemiFinal();
        $hasFinal = $setting->hasFinal();

        return [
            [
                'key' => 'penyisihan',
                'label' => 'Penyisihan',
                'subtitle' => $athleteCount.' atlet',
                'unused' => false,
            ],
            [
                'key' => 'perempat-final',
                'label' => 'Perempat Final',
                'subtitle' => $hasQuarterFinal ? 'Menunggu hasil' : 'Tidak dipakai',
                'unused' => ! $hasQuarterFinal,
            ],
            [
                'key' => 'semifinal',
                'label' => 'Semifinal',
                'subtitle' => $hasSemiFinal ? $setting->semi_finalists.' kursi' : 'Tidak dipakai',
                'unused' => ! $hasSemiFinal,
            ],
            [
                'key' => 'final',
                'label' => 'Final',
                'subtitle' => $hasFinal ? $setting->finalists.' kursi' : 'Tidak dipakai',
                'unused' => ! $hasFinal,
            ],
            [
                'key' => 'juara',
                'label' => 'Juara',
                'subtitle' => $setting->champion_count.' juara teratas',
                'unused' => false,
            ],
        ];
    }

    private function bib(mixed $bib): ?string
    {
        $bib = trim((string) $bib);

        return $bib === '' ? null : $bib;
    }

    /** @return array<int, string> */
    private function categories(Event $event): array
    {
        return collect($event->category_rules ?: collect($event->categories ?: [])->map(fn ($name): array => ['name' => $name])->all())
            ->pluck('name')
            ->map(fn ($name): string => trim((string) $name))
            ->filter()
            ->values()
            ->all();
    }
}
