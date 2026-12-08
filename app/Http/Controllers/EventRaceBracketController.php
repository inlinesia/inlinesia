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
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventRaceBracketController extends Controller
{
    /** Urutan kolom babak pada bagan. Podium digambar terpisah. */
    private const STAGE_ORDER = ['penyisihan', 'perempatfinal', 'semifinal', 'final'];

    private const STAGE_LABELS = [
        'penyisihan' => 'Penyisihan',
        'perempatfinal' => 'Perempat Final',
        'semifinal' => 'Semifinal',
        'final' => 'Final',
        'podium' => 'Podium',
    ];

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
        $config = $setting->bracketConfig();
        $projection = $this->projection($athletes->count(), $config);
        $columns = $this->columns($athletes, $heats, $projection);
        $podium = $this->podium($setting, $heats, $projection);

        return view('verified.events.race.bracket', [
            'canManage' => $canManage,
            'event' => $event,
            'category' => $category,
            'race' => $race,
            'gender' => $gender,
            'genderLabel' => $genderLabel,
            'setting' => $setting,
            'stageSettings' => collect(self::STAGE_LABELS)
                ->map(fn (string $label, string $key): array => [
                    'key' => $key,
                    'label' => $label,
                    'mode' => $config[$key]['mode'],
                    'per_heat' => $config[$key]['per_heat'],
                    'advance' => $config[$key]['advance'],
                    'is_podium' => $key === 'podium',
                ])
                ->values()
                ->all(),
            'modes' => EventCategoryRaceSetting::BRACKET_MODES,
            'columns' => $columns,
            'podium' => $podium,
            'showsPodium' => $config['podium']['mode'] !== 'skip',
            'hasBracketData' => $athletes->isNotEmpty()
                || $heats->contains(fn (Collection $stageHeats): bool => $stageHeats->isNotEmpty())
                || collect($podium)->contains(fn (array $winner): bool => ! $winner['empty']),
        ]);
    }

    /**
     * Simpan pengaturan per babak (mode, orang per heat, yang lolos) lalu
     * selaraskan angka babak awal yang dipakai mesin hari lomba.
     */
    public function saveSettings(Request $request, Event $event): RedirectResponse
    {
        abort_unless($this->canManage($request, $event), 403);

        $category = trim((string) $request->input('kategori'));
        $race = trim((string) $request->input('mata_lomba'));
        $races = $event->racesForCategory($category);

        abort_unless($category !== '' && in_array($race, $races, true), 404, 'Kategori atau mata lomba tidak dikenal.');

        $validated = $request->validate([
            'stages' => ['required', 'array'],
            'stages.*.mode' => ['required', Rule::in(array_keys(EventCategoryRaceSetting::BRACKET_MODES))],
            'stages.*.per_heat' => ['required', 'integer', 'min:1', 'max:50'],
            'stages.*.advance' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $config = [];
        foreach (array_keys(self::STAGE_LABELS) as $key) {
            $stage = $validated['stages'][$key];
            $perHeat = max(1, (int) $stage['per_heat']);

            $config[$key] = [
                'mode' => (string) $stage['mode'],
                'per_heat' => $perHeat,
                'advance' => max(1, min($perHeat, (int) $stage['advance'])),
            ];
        }

        $setting = $event->raceSettings()->firstOrCreate([
            'category' => $category,
            'race' => $race,
        ]);

        $entrantCount = $this->heats->entrantsFor($event, $category, $race)->count();
        $projection = $this->projection($entrantCount, $config);

        $setting->fill([
            'bracket_config' => $config,
            'runners_per_heat' => $config['penyisihan']['per_heat'],
            'qualify_count' => $config['penyisihan']['advance'],
            'stages' => $this->stageFormat($config),
            'semi_finalists' => max(2, $projection['semifinal']['incoming']),
            'finalists' => max(2, (int) $setting->champion_count, $projection['final']['incoming']),
        ])->save();

        return redirect()
            ->route('owner.events.race.bracket', array_filter([
                'event' => $event,
                'kategori' => $category,
                'mata_lomba' => $race,
                'gender' => (string) $request->input('gender', ''),
            ], fn ($value): bool => $value !== ''))
            ->with('status', 'Pengaturan bagan '.$category.' · '.$race.' disimpan.');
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
     * baris pesertanya. Bila gender dipilih, hanya baris dan babak gender
     * itu yang dibawa supaya KU Putra dan Putri tidak tercampur.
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
     * Hitung kursi tiap tahap dari pengaturan: jumlah heat = peserta dibagi
     * orang per heat, dan yang lolos = kuota per heat dikali heat yang ada.
     * Contoh: 3 heat dengan 2 lolos = 6 kursi babak berikutnya; 3 lolos = 9.
     *
     * @param  array<string, array{mode: string, per_heat: int, advance: int}>  $config
     * @return array<string, array{mode: string, per_heat: int, advance: int, incoming: int, heats: int, advancing: int}>
     */
    private function projection(int $entrants, array $config): array
    {
        $projection = [];
        $pool = max(0, $entrants);
        $stopped = false;

        foreach (self::STAGE_ORDER as $key) {
            $stage = $config[$key];
            $mode = $stopped ? 'skip' : $stage['mode'];
            $perHeat = max(1, (int) $stage['per_heat']);
            $advance = max(1, min($perHeat, (int) $stage['advance']));

            $advancing = $this->advancingCount($pool, $perHeat, $advance);

            $projection[$key] = [
                'mode' => $mode,
                'per_heat' => $perHeat,
                'advance' => $advance,
                'incoming' => $pool,
                'heats' => $pool > 0 ? (int) ceil($pool / $perHeat) : 0,
                'advancing' => $mode === 'skip' ? $pool : $advancing,
            ];

            if ($mode !== 'skip') {
                $pool = $advancing;
            }

            if ($mode === 'podium') {
                $stopped = true;
            }
        }

        return $projection;
    }

    /**
     * Empat kolom babak, masing-masing berisi kartu pengaturan ringkas dan
     * daftar kotak heat. Kolom yang formatnya tidak dipakai tetap tampil
     * supaya alur penyisihan → juara konsisten.
     *
     * @param  Collection<int, array{bib: ?string, name: string}>  $athletes
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @param  array<string, array{mode: string, per_heat: int, advance: int, incoming: int, heats: int, advancing: int}>  $projection
     * @return array<int, array<string, mixed>>
     */
    private function columns(Collection $athletes, Collection $heats, array $projection): array
    {
        $columns = [];

        foreach (self::STAGE_ORDER as $key) {
            $info = $projection[$key];
            $source = $this->sourceRows($key, $athletes, $heats);
            $total = max($info['incoming'], $source->count());
            $boxes = $this->heatBoxes($this->heatSizes($total, $info['per_heat']), $source, $info);

            $columns[] = [
                'key' => $key,
                'label' => self::STAGE_LABELS[$key],
                'badge' => match ($info['mode']) {
                    'skip' => 'DILEWATI',
                    'podium' => 'LANGSUNG PODIUM',
                    default => 'AKTIF',
                },
                'is_used' => $info['mode'] !== 'skip',
                'is_podium_round' => $info['mode'] === 'podium',
                'incoming' => $info['incoming'],
                'advancing' => $info['advancing'],
                'settings' => [
                    ['label' => 'Orang per Heat', 'value' => (string) $info['per_heat']],
                    ['label' => 'Yang Lolos', 'value' => (string) $info['advance']],
                    ['label' => 'Peserta Masuk', 'value' => $info['incoming'].' atlet'],
                ],
                'summary' => $info['mode'] === 'skip'
                    ? $info['incoming'].' peserta diteruskan tanpa babak'
                    : $info['heats'].' heat · '.$info['incoming'].' peserta → '.$info['advancing'].' lolos',
                'heats' => $boxes,
            ];
        }

        return $columns;
    }

    /**
     * Nama yang mengisi tiap slot: atlet berkategori pada penyisihan, lalu
     * hasil babak yang sudah tersusun pada tahap berikutnya.
     *
     * @param  Collection<int, array{bib: ?string, name: string}>  $athletes
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return Collection<int, array{bib: ?string, name: string, qualified: bool, place: ?int}>
     */
    private function sourceRows(string $key, Collection $athletes, Collection $heats): Collection
    {
        $actual = $this->stageRows($key, $heats);

        if ($key !== 'penyisihan' || $athletes->isEmpty()) {
            return $actual;
        }

        $qualified = $actual
            ->filter(fn (array $row): bool => $row['qualified'])
            ->keyBy(fn (array $row): string => ($row['bib'] ?? '').'|'.$row['name']);

        return $athletes
            ->map(fn (array $athlete): array => [
                'bib' => $athlete['bib'],
                'name' => $athlete['name'],
                'qualified' => $qualified->has(($athlete['bib'] ?? '').'|'.$athlete['name']),
                'place' => null,
            ])
            ->values();
    }

    /**
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return Collection<int, array{bib: ?string, name: string, qualified: bool, place: ?int}>
     */
    private function stageRows(string $key, Collection $heats): Collection
    {
        $stages = match ($key) {
            'penyisihan' => ['heat', 'qualification'],
            'perempatfinal' => ['perempatfinal'],
            'semifinal' => ['semi_final'],
            'final' => ['final'],
            default => [],
        };

        return collect($stages)
            ->flatMap(fn (string $stage) => $heats->get($stage, collect()))
            ->flatMap(fn (EventRaceHeat $heat) => $heat->entries)
            ->map(fn (EventRaceEntry $entry): array => [
                'bib' => $this->bib($entry->registration?->bib_number),
                'name' => (string) ($entry->registration?->participant_name ?? 'Peserta'),
                'qualified' => (bool) $entry->is_qualified,
                'place' => $entry->place,
            ])
            ->values();
    }

    /**
     * @param  array<int, int>  $sizes
     * @param  Collection<int, array{bib: ?string, name: string, qualified: bool, place: ?int}>  $source
     * @param  array{mode: string, per_heat: int, advance: int, incoming: int, heats: int, advancing: int}  $info
     * @return array<int, array{label: string, quota: string, slots: array<int, array{number: int, bib: ?string, name: string, qualified: bool, empty: bool, place: ?int}>}>
     */
    private function heatBoxes(array $sizes, Collection $source, array $info): array
    {
        $boxes = [];
        $cursor = 0;

        foreach ($sizes as $index => $size) {
            $slots = [];

            for ($number = 1; $number <= $size; $number++) {
                $row = $source->get($cursor);
                $cursor++;

                $slots[] = [
                    'number' => $number,
                    'bib' => $row['bib'] ?? null,
                    'name' => $row['name'] ?? '',
                    'qualified' => (bool) ($row['qualified'] ?? false),
                    'place' => $row['place'] ?? null,
                    'empty' => $row === null,
                ];
            }

            $qualified = collect($slots)->where('qualified', true)->count();

            $boxes[] = [
                'label' => 'HEAT '.($index + 1),
                'quota' => $info['mode'] === 'skip'
                    ? 'Diteruskan'
                    : ($size === 0 ? 'Kosong' : 'Lolos: '.$qualified.'/'.$info['advance']),
                'slots' => $slots,
            ];
        }

        return $boxes;
    }

    /** @return array<int, int> */
    private function heatSizes(int $total, int $perHeat): array
    {
        $sizes = [];

        for ($remaining = max(0, $total); $remaining > 0; $remaining -= $perHeat) {
            $sizes[] = min($perHeat, $remaining);
        }

        return $sizes;
    }

    /**
     * Podium juara dari hasil final, atau dari babak yang diatur
     * "langsung podium". Kursi tetap tampil kosong sampai pemenangnya ada.
     *
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @param  array<string, array{mode: string, per_heat: int, advance: int, incoming: int, heats: int, advancing: int}>  $projection
     * @return array<int, array{rank: int, bib: ?string, name: string, empty: bool}>
     */
    private function podium(EventCategoryRaceSetting $setting, Collection $heats, array $projection): array
    {
        $rows = $this->stageRows('final', $heats)
            ->filter(fn (array $row): bool => $row['place'] !== null)
            ->sortBy(fn (array $row): int => (int) $row['place'])
            ->values();

        if ($rows->isEmpty()) {
            $podiumStage = collect($projection)
                ->filter(fn (array $stage): bool => $stage['mode'] === 'podium')
                ->keys()
                ->last();

            if ($podiumStage !== null) {
                $rows = $this->stageRows($podiumStage, $heats)
                    ->filter(fn (array $row): bool => $row['qualified'])
                    ->sortBy(fn (array $row): int => (int) ($row['place'] ?? PHP_INT_MAX))
                    ->values();
            }
        }

        return collect(range(1, max(1, (int) $setting->champion_count)))
            ->map(function (int $rank) use ($rows): array {
                $row = $rows->get($rank - 1);

                return [
                    'rank' => $rank,
                    'bib' => $row['bib'] ?? null,
                    'name' => $row['name'] ?? '',
                    'empty' => $row === null,
                ];
            })
            ->all();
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

    /**
     * Format tahap yang setara dengan pilihan mode: babak terakhir yang
     * tidak dilewati menentukan titik berhenti tangga babak.
     *
     * @param  array<string, array{mode: string, per_heat: int, advance: int}>  $config
     */
    private function stageFormat(array $config): string
    {
        return match (true) {
            $config['perempatfinal']['mode'] !== 'skip' => 'perempatfinal',
            $config['semifinal']['mode'] !== 'skip' => 'semi_final',
            $config['final']['mode'] !== 'skip' => 'direct_final',
            default => 'no_final',
        };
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
