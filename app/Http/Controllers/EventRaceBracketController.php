<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use App\Models\EventRaceEntry;
use App\Models\EventRaceGroup;
use App\Models\EventRaceHeat;
use App\Models\EventRegistration;
use App\Services\RaceHeatBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class EventRaceBracketController extends Controller
{
    public function __construct(private readonly RaceHeatBuilder $heats) {}

    /** Halaman bagan turnamen: penyisihan → perempat final → semifinal → final → juara. */
    public function show(Request $request, Event $event): View
    {
        $canManage = $this->canManage($request, $event);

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

        $gender = $request->query('gender');
        $gender = is_string($gender) && in_array($gender, ['male', 'female'], true) ? $gender : '';
        $genderLabel = $gender === '' ? '' : EventRaceGroup::genderLabelFor($gender);

        $setting = $event->raceSettingFor($category, $race);

        // Pengelola selalu boleh membuka; peserta hanya boleh melihat bagan
        // yang sudah disimpan/dirilis panitia.
        abort_unless($canManage || $setting->isBracketReleased(), 403);

        $athletes = $this->athletes($event, $category, $race, $gender);
        $heats = $this->heats($event, $category, $race, $gender);
        $podium = $this->podium($setting, $heats);

        return view('verified.events.race.bracket', [
            'canManage' => $canManage,
            'event' => $event,
            'category' => $category,
            'race' => $race,
            'gender' => $gender,
            'genderLabel' => $genderLabel,
            'setting' => $setting,
            'columns' => $this->columns($setting, $athletes, $heats),
            'podium' => $podium,
            'hasBracketData' => $athletes->isNotEmpty()
                || $heats->contains(fn (Collection $stageHeats): bool => $stageHeats->isNotEmpty())
                || collect($podium)->contains(fn (array $winner): bool => ! $winner['empty']),
        ]);
    }

    /**
     * Simpan (rilis) atau tarik bagan untuk satu KU + mata lomba supaya
     * peserta bisa melihatnya dari dasbor mereka.
     */
    public function release(Request $request, Event $event): RedirectResponse
    {
        abort_unless($this->canManage($request, $event), 403);

        $category = trim((string) $request->input('kategori'));
        $race = trim((string) $request->input('mata_lomba'));
        $races = $event->racesForCategory($category);

        abort_unless($category !== '' && in_array($race, $races, true), 404, 'Kategori atau mata lomba tidak dikenal.');

        $setting = $event->raceSettings()->firstOrCreate([
            'category' => $category,
            'race' => $race,
        ]);

        $release = $request->boolean('release');
        $setting->update(['bracket_released_at' => $release ? now() : null]);

        $query = array_filter([
            'kategori' => $category,
            'mata_lomba' => $race,
            'gender' => (string) $request->input('gender', ''),
        ], fn (string $value): bool => $value !== '');

        return redirect()
            ->route('owner.events.race.bracket', array_merge(['event' => $event], $query))
            ->with('status', $release
                ? 'Bagan '.$category.' · '.$race.' disimpan dan sekarang bisa dilihat peserta.'
                : 'Bagan '.$category.' · '.$race.' ditarik dari peserta.');
    }

    /** Pemilik event yang sudah disetujui dan admin boleh mengubah rilis. */
    private function canManage(Request $request, Event $event): bool
    {
        $user = $request->user();

        return $user->role === 'admin'
            || ($event->submitted_by === $user->id && $event->status === 'approved');
    }

    /**
     * Seluruh atlet yang sudah masuk KU dan mata lomba ini, memakai aturan
     * yang sama dengan penyusun babak: diterima panitia, sudah membayar
     * (kecuali event gratis), dan pendaftarannya tidak dibatalkan.
     *
     * @return Collection<int, array{bib: ?string, name: string}>
     */
    private function athletes(Event $event, string $category, string $race, string $gender): Collection
    {
        return $this->heats->entrantsFor($event, $category, $race)
            ->filter(fn (EventRegistration $registration): bool => $gender === '' || (string) $registration->gender === $gender)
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
     * Babak yang sudah tersusun, dikelompokkan per tahap, lengkap dengan
     * baris pesertanya. Bagan hanya membaca; perubahan hasil tetap di hari
     * lomba. Bila gender dipilih, hanya baris dan babak gender itu yang
     * dibawa supaya KU Putra dan Putri tidak tercampur.
     *
     * @return Collection<string, Collection<int, EventRaceHeat>>
     */
    private function heats(Event $event, string $category, string $race, string $gender): Collection
    {
        return $event->raceHeats()
            ->where('category', $category)
            ->where('race', $race)
            ->when($gender !== '', fn ($query) => $query->whereHas('entries', fn ($entries) => $entries->where('gender', $gender)))
            ->with([
                'entries' => fn ($query) => $query
                    ->when($gender !== '', fn ($entries) => $entries->where('gender', $gender))
                    ->orderBy('lane'),
                'entries.registration:id,participant_name,bib_number',
            ])
            ->orderBy('number')
            ->get()
            ->groupBy('stage');
    }

    /**
     * Empat kolom babak, masing-masing berisi kartu pengaturan ringkas dan
     * daftar kotak heat. Kolom yang formatnya tidak dipakai tetap tampil
     * supaya alur penyisihan → juara konsisten.
     *
     * @param  Collection<int, array{bib: ?string, name: string}>  $athletes
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return array<int, array{
     *     key: string,
     *     label: string,
     *     badge: string,
     *     is_used: bool,
     *     settings: array<int, array{label: string, value: string}>,
     *     summary: string,
     *     heats: array<int, array{label: string, quota: string, slots: array<int, array{number: int, bib: ?string, name: string, qualified: bool, empty: bool, place: ?int}>}>
     * }>
     */
    private function columns(EventCategoryRaceSetting $setting, Collection $athletes, Collection $heats): array
    {
        $ladder = $setting->stageLadder();
        $entrantCount = $athletes->count();
        $perHeat = max(1, $setting->effectiveRunnersPerHeat($entrantCount));
        $qualify = max(1, min($perHeat, (int) $setting->qualify_count));

        $hasQuarterFinal = in_array('perempatfinal', $ladder, true);
        $hasSemiFinal = in_array('semi_final', $ladder, true);
        $hasFinal = in_array('final', $ladder, true);

        // Perkiraan kursi tiap tahap dipakai untuk menggambar kotak kosong
        // sebelum babaknya benar-benar disusun.
        $afterPenyisihan = $this->advancingCount($entrantCount, $perHeat, $qualify);
        $semiSeats = min(
            max(2, (int) $setting->semi_finalists ?: $this->advancingCount($afterPenyisihan, $perHeat, $qualify)),
            max(2, $afterPenyisihan)
        );
        $finalSeats = min(
            max(2, (int) $setting->finalists ?: $this->advancingCount($semiSeats, $perHeat, $qualify)),
            max(2, $semiSeats)
        );

        $penyisihanHeats = $this->heatBoxes($heats->get('heat', collect()), $setting);

        if ($heats->has('qualification')) {
            $penyisihanHeats = array_merge(
                $penyisihanHeats,
                $this->heatBoxes($heats->get('qualification', collect()), $setting, 'Penyisihan')
            );
        }

        if ($penyisihanHeats === []) {
            $penyisihanHeats = $this->athleteHeatBoxes($athletes, $perHeat, $qualify);
        }

        return [
            [
                'key' => 'penyisihan',
                'label' => 'Penyisihan',
                'badge' => 'AKTIF',
                'is_used' => true,
                'settings' => [
                    ['label' => 'Orang per Heat', 'value' => (string) $perHeat],
                    ['label' => 'Yang Lolos per Heat', 'value' => (string) $qualify],
                    ['label' => 'Peserta', 'value' => $entrantCount.' atlet'],
                ],
                'summary' => count($penyisihanHeats).' heat · '.$entrantCount.' peserta',
                'heats' => $penyisihanHeats,
            ],
            [
                'key' => 'perempat-final',
                'label' => 'Perempat Final',
                'badge' => $hasQuarterFinal ? 'AKTIF' : 'DILEWATI',
                'is_used' => $hasQuarterFinal,
                'settings' => [
                    ['label' => 'Kursi', 'value' => $hasQuarterFinal ? (string) $afterPenyisihan : 'Tidak dipakai'],
                    ['label' => 'Orang per Heat', 'value' => (string) $perHeat],
                    ['label' => 'Yang Lolos', 'value' => (string) $qualify],
                ],
                'summary' => $hasQuarterFinal
                    ? ($heats->has('perempatfinal') ? $this->columnSummary($heats->get('perempatfinal')) : 'Menunggu hasil penyisihan')
                    : 'Format tidak memakai babak ini',
                'heats' => $hasQuarterFinal
                    ? $this->stageHeatBoxes($heats, 'perempatfinal', $setting, $afterPenyisihan, $perHeat)
                    : [],
            ],
            [
                'key' => 'semifinal',
                'label' => 'Semifinal',
                'badge' => $hasSemiFinal ? 'AKTIF' : 'DILEWATI',
                'is_used' => $hasSemiFinal,
                'settings' => [
                    ['label' => 'Kursi', 'value' => $hasSemiFinal ? (string) $semiSeats : 'Tidak dipakai'],
                    ['label' => 'Orang per Heat', 'value' => (string) $perHeat],
                    ['label' => 'Yang Lolos', 'value' => (string) $qualify],
                ],
                'summary' => $hasSemiFinal
                    ? ($heats->has('semi_final') ? $this->columnSummary($heats->get('semi_final')) : 'Menunggu pemenang babak sebelumnya')
                    : 'Format tidak memakai babak ini',
                'heats' => $hasSemiFinal
                    ? $this->stageHeatBoxes($heats, 'semi_final', $setting, $semiSeats, $perHeat)
                    : [],
            ],
            [
                'key' => 'final',
                'label' => 'Final',
                'badge' => $hasFinal ? 'AKTIF' : 'DILEWATI',
                'is_used' => $hasFinal,
                'settings' => [
                    ['label' => 'Kursi', 'value' => $hasFinal ? (string) $finalSeats : 'Tidak dipakai'],
                    ['label' => 'Orang per Heat', 'value' => (string) $perHeat],
                    ['label' => 'Juara', 'value' => (string) $setting->champion_count],
                ],
                'summary' => $hasFinal
                    ? ($heats->has('final') ? $this->columnSummary($heats->get('final')) : 'Menunggu pemenang babak sebelumnya')
                    : 'Format tidak memakai babak ini',
                'heats' => $hasFinal
                    ? $this->stageHeatBoxes($heats, 'final', $setting, $finalSeats, $perHeat, true)
                    : [],
            ],
        ];
    }

    /**
     * Kotak heat satu tahap: pakai babak yang sudah ada, atau gambar kursi
     * kosong sebanyak perkiraan kursi tahap itu.
     *
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return array<int, array{label: string, quota: string, slots: array<int, array{number: int, bib: ?string, name: string, qualified: bool, empty: bool, place: ?int}>}>
     */
    private function stageHeatBoxes(Collection $heats, string $stage, EventCategoryRaceSetting $setting, int $seats, int $perHeat, bool $isFinal = false): array
    {
        $boxes = $this->heatBoxes($heats->get($stage, collect()), $setting, null, $isFinal);

        return $boxes !== [] ? $boxes : $this->emptyHeatBoxes($seats, $perHeat);
    }

    /**
     * @param  Collection<int, EventRaceHeat>  $heats
     * @return array<int, array{label: string, quota: string, slots: array<int, array{number: int, bib: ?string, name: string, qualified: bool, empty: bool, place: ?int}>}>
     */
    private function heatBoxes(Collection $heats, EventCategoryRaceSetting $setting, ?string $stageLabel = null, bool $isFinal = false): array
    {
        return $heats->map(function (EventRaceHeat $heat) use ($setting, $stageLabel, $isFinal): array {
            $qualified = $heat->entries->where('is_qualified', true)->count();
            $gender = (string) $heat->gender;

            return [
                'label' => ($stageLabel ? $stageLabel.' ' : 'HEAT ').$heat->number
                    .($gender !== '' ? ' · '.EventRaceGroup::genderLabelFor($gender) : ''),
                'quota' => $heat->entries->isEmpty()
                    ? 'Kosong'
                    : ($isFinal
                        ? $heat->entries->where('status', EventRaceEntry::STATUS_FINISHED)->count().' finis'
                        : 'Lolos: '.$qualified.'/'.max(1, (int) $setting->qualify_count)),
                'slots' => $heat->entries->values()->map(fn (EventRaceEntry $entry, int $index): array => [
                    'number' => $index + 1,
                    'bib' => $this->bib($entry->registration?->bib_number),
                    'name' => (string) ($entry->registration?->participant_name ?? 'Peserta'),
                    'qualified' => (bool) $entry->is_qualified,
                    'empty' => false,
                    'place' => $entry->place,
                ])->all(),
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, array{bib: ?string, name: string}>  $athletes
     * @return array<int, array{label: string, quota: string, slots: array<int, array{number: int, bib: ?string, name: string, qualified: bool, empty: bool, place: ?int}>}>
     */
    private function athleteHeatBoxes(Collection $athletes, int $perHeat, int $qualify): array
    {
        $boxes = [];
        $number = 0;

        foreach ($athletes->chunk(max(1, $perHeat)) as $chunk) {
            $number++;
            $boxes[] = [
                'label' => 'HEAT '.$number,
                'quota' => 'Lolos: 0/'.$qualify,
                'slots' => $chunk->values()->map(fn (array $athlete, int $index): array => [
                    'number' => $index + 1,
                    'bib' => $athlete['bib'],
                    'name' => $athlete['name'],
                    'qualified' => false,
                    'empty' => false,
                    'place' => null,
                ])->all(),
            ];
        }

        return $boxes;
    }

    /**
     * @return array<int, array{label: string, quota: string, slots: array<int, array{number: int, bib: ?string, name: string, qualified: bool, empty: bool, place: ?int}>}>
     */
    private function emptyHeatBoxes(int $seats, int $perHeat): array
    {
        $seats = max(1, $seats);
        $perHeat = max(1, $perHeat);
        $boxes = [];
        $remaining = $seats;
        $number = 0;

        while ($remaining > 0) {
            $number++;
            $size = min($perHeat, $remaining);
            $remaining -= $size;

            $boxes[] = [
                'label' => 'HEAT '.$number,
                'quota' => 'Menunggu',
                'slots' => array_map(fn (int $index): array => [
                    'number' => $index,
                    'bib' => null,
                    'name' => '',
                    'qualified' => false,
                    'empty' => true,
                    'place' => null,
                ], range(1, $size)),
            ];
        }

        return $boxes;
    }

    /**
     * Podium juara dari hasil final. Bila final belum ada hasil, semua kursi
     * tetap tampil kosong sampai pemenangnya ditetapkan.
     *
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return array<int, array{rank: int, bib: ?string, name: string, empty: bool}>
     */
    private function podium(EventCategoryRaceSetting $setting, Collection $heats): array
    {
        $finalists = $heats->get('final', collect())
            ->flatMap(fn (EventRaceHeat $heat) => $heat->entries)
            ->filter(fn (EventRaceEntry $entry): bool => $entry->status === EventRaceEntry::STATUS_FINISHED)
            ->sortBy(fn (EventRaceEntry $entry): array => [(int) ($entry->place ?? PHP_INT_MAX), (int) $entry->id])
            ->unique(fn (EventRaceEntry $entry): int => (int) $entry->event_registration_id)
            ->values();

        return collect(range(1, max(1, (int) $setting->champion_count)))
            ->map(function (int $rank) use ($finalists): array {
                /** @var EventRaceEntry|null $entry */
                $entry = $finalists->get($rank - 1);

                return [
                    'rank' => $rank,
                    'bib' => $entry ? $this->bib($entry->registration?->bib_number) : null,
                    'name' => $entry ? (string) ($entry->registration?->participant_name ?? 'Peserta') : '',
                    'empty' => $entry === null,
                ];
            })
            ->all();
    }

    /** @param Collection<int, EventRaceHeat> $heats */
    private function columnSummary(Collection $heats): string
    {
        $slots = $heats->sum(fn (EventRaceHeat $heat): int => $heat->entries->count());

        return $heats->count().' heat · '.$slots.' peserta';
    }

    /**
     * Perkiraan jumlah atlet yang lolos dari satu kumpulan heat: tiap heat
     * mengambil kuota, tetapi tidak lebih dari jumlah atlet di heat itu.
     */
    private function advancingCount(int $pool, int $perHeat, int $qualify): int
    {
        $pool = max(0, $pool);
        $perHeat = max(1, $perHeat);
        $qualify = max(1, min($perHeat, $qualify));
        $advancing = 0;

        for ($remaining = $pool; $remaining > 0; $remaining -= $perHeat) {
            $advancing += min($qualify, min($perHeat, $remaining));
        }

        return $advancing;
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
