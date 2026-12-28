<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use App\Models\EventRaceEntry;
use App\Models\EventRaceGroup;
use App\Models\EventRaceHeat;
use App\Models\EventRegistration;
use App\Models\Sponsor;
use App\Services\ChampionHistory;
use App\Services\RaceHeatBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
    ];

    public function __construct(private readonly RaceHeatBuilder $heats) {}

    /** Halaman bagan turnamen: penyisihan → perempat final → semifinal → final → juara. */
    public function show(Request $request, Event $event): View
    {
        return view('verified.events.race.bracket', $this->bracketData($request, $event));
    }

    /**
     * Bagan turnamen versi React: tampilan (kolom babak, heat, podium) sama
     * dengan Blade lewat bracketData(). Pengaturan babak dan eksekusi hasil
     * heat tetap lewat halaman/endpoint Laravel yang sudah ada.
     */
    public function reactShow(Request $request, Event $event): View
    {
        $data = $this->bracketData($request, $event);
        $setting = $data['setting'];
        $canManage = $data['canManage'];

        return view('react.event-race-bracket', [
            'reactEventRaceBracketProps' => [
                'canManage' => $canManage,
                'event' => [
                    'id' => $event->id,
                    'name' => $event->name,
                    'startDate' => $event->start_date->format('d/m/Y'),
                    'venue' => $event->venue,
                ],
                'categories' => $this->categories($event),
                'category' => $data['category'],
                'races' => $event->racesForCategory($data['category']),
                'race' => $data['race'],
                'gender' => $data['gender'],
                'genderLabel' => $data['genderLabel'],
                'released' => $setting->isBracketReleased(),
                'stageSettings' => $data['stageSettings'],
                'modes' => $data['modes'],
                'systems' => $data['systems'],
                'currentSystem' => $data['currentSystem'],
                'columns' => collect($data['columns'])->map(fn (array $column): array => [
                    'key' => $column['key'],
                    'label' => $column['label'],
                    'badge' => $column['badge'],
                    'isUsed' => $column['is_used'],
                    'isPodiumRound' => $column['is_podium_round'],
                    'summary' => $column['summary'],
                    'heats' => collect($column['heats'])->map(fn (array $heat): array => [
                        'label' => $heat['label'],
                        'quota' => $heat['quota'],
                        'slots' => collect($heat['slots'])->map(fn (array $slot): array => [
                            'number' => $slot['number'],
                            'bib' => $slot['bib'],
                            'name' => $slot['empty'] ? null : $slot['name'],
                            'empty' => $slot['empty'],
                            'qualified' => $slot['qualified'],
                            'place' => $slot['place'],
                            'time' => $slot['time'],
                            'points' => $slot['points'],
                        ])->all(),
                    ])->all(),
                ])->all(),
                'podium' => $data['podium'],
                'hasBracketData' => $data['hasBracketData'],
                'statusMessage' => session('status'),
                'warnings' => session('warnings', []),
                'validationErrors' => session('errors')?->getBag('default')->all() ?? [],
                'bracketUrl' => route('owner.events.race.bracket', ['event' => $event, 'kategori' => $data['category'], 'mata_lomba' => $data['race'], 'gender' => $data['gender'] ?: null]),
                'dayUrl' => route('owner.events.race.day', ['event' => $event, 'kategori' => $data['category'], 'mata_lomba' => $data['race']]),
                'raceOrderUrl' => route('events.race.order', $event),
                'mainWebSponsors' => Sponsor::query()
                    ->web()->approved()->active()
                    ->where('package', Sponsor::PACKAGE_WEB_MAIN)
                    ->get()
                    ->map(fn (Sponsor $sponsor): array => [
                        'id' => $sponsor->id,
                        'name' => $sponsor->brand_name,
                        'imageUrl' => Storage::url($sponsor->logo_path),
                        'websiteUrl' => $sponsor->website_url,
                    ])->values()->all(),
                'user' => [
                    'name' => $request->user()->name,
                    'role' => $request->user()->role,
                    'isAdmin' => $request->user()->role === 'admin',
                    'hasVerifiedEmail' => $request->user()->hasVerifiedEmail(),
                    'canManageEvents' => true,
                ],
                'csrfToken' => csrf_token(),
                'logoUrl' => asset('images/inlinesia%20logo.png'),
                'routes' => [
                    'home' => route('home'),
                    'login' => route('login'),
                    'register' => route('register'),
                    'profile' => route('profile.show'),
                    'dashboard' => route('guest.dashboard'),
                    'eventApplication' => route('event-applications.create'),
                    'logout' => route('logout'),
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                    'bladeBracket' => route('owner.events.race.bracket', $event),
                ],
            ],
        ]);
    }

    /**
     * Data bagan yang dipakai bersama oleh tampilan Blade dan React.
     *
     * @return array<string, mixed>
     */
    private function bracketData(Request $request, Event $event): array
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

        // Bagan yang sudah dirilis selalu bisa dieksekusi pengelola: bila
        // heat penyisihan belum pernah tersusun (misalnya pengaturan dan
        // rilis dilakukan sebelum penyusunan otomatis ada), susun sekarang
        // dari pengaturan babak yang tersimpan — tanpa langkah susun
        // terpisah di halaman mana pun.
        if ($canManage && $setting->isBracketReleased() && $this->actualStageHeats('penyisihan', $heats)->isEmpty()) {
            $this->arrangePenyisihanIfNeeded($event, $setting);
            $heats = $this->heats($event, $category, $race, $gender);
        }

        $config = $setting->bracketConfig();
        $projection = $this->projection($athletes->count(), $config, $setting);
        $columns = $this->columns($athletes, $heats, $projection);
        $podium = $this->podium($setting, $heats);

        return [
            'canManage' => $canManage,
            'event' => $event,
            'category' => $category,
            'race' => $race,
            'gender' => $gender,
            'genderLabel' => $genderLabel,
            'setting' => $setting,
            'stageSettings' => collect(self::STAGE_ORDER)
                ->map(fn (string $key): array => [
                    'key' => $key,
                    'label' => self::STAGE_LABELS[$key],
                    'mode' => $config[$key]['mode'],
                    'per_heat' => $config[$key]['per_heat'],
                    'advance' => $config[$key]['advance'],
                ])
                ->values()
                ->all(),
            'modes' => EventCategoryRaceSetting::BRACKET_MODES,
            'systems' => EventCategoryRaceSetting::BRACKET_SYSTEMS,
            'currentSystem' => $setting->bracketSystem(),
            'columns' => $columns,
            'podium' => $podium,
            'hasBracketData' => $athletes->isNotEmpty()
                || $heats->contains(fn (Collection $stageHeats): bool => $stageHeats->isNotEmpty())
                || collect($podium)->contains(fn (array $winner): bool => ! $winner['empty']),
        ];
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
            'system' => ['nullable', Rule::in(['qualification', 'points', 'timer'])],
            'stages' => ['required', 'array'],
            'stages.*.mode' => ['required', Rule::in(array_keys(EventCategoryRaceSetting::BRACKET_MODES))],
            'stages.*.per_heat' => ['required', 'integer', 'min:1', 'max:50'],
            'stages.*.advance' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $setting = $event->raceSettings()->firstOrCreate([
            'category' => $category,
            'race' => $race,
        ]);

        $scheme = $validated['system'] ?? $setting->bracketConfig()['system'] ?? $setting->scoring_system;
        $entrantCount = $this->heats->entrantsFor($event, $category, $race)->count();

        $config = [];
        foreach (self::STAGE_ORDER as $key) {
            $stage = $validated['stages'][$key];
            $perHeat = max(1, (int) $stage['per_heat']);

            $config[$key] = [
                'mode' => (string) $stage['mode'],
                'per_heat' => $perHeat,
                'advance' => max(1, min($perHeat, (int) $stage['advance'])),
            ];
        }

        // Podium adalah keputusan akhir, bukan babak: tidak ada konfigurasi
        // heat atau pengaturan babak podium yang disimpan.
        $config['system'] = $scheme;

        $projection = $this->projection($entrantCount, $config);

        // Mode "langsung podium" pada satu babak otomatis melewati babak
        // setelahnya, sama seperti tampilan piramid dan perhitungan kursi.
        $effectiveConfig = $config;
        $effectiveConfig['perempatfinal']['mode'] = $projection['perempatfinal']['mode'];
        $effectiveConfig['semifinal']['mode'] = $projection['semifinal']['mode'];
        $effectiveConfig['final']['mode'] = $projection['final']['mode'];

        // Orang-per-heat babak lanjutan yang nilainya sama dengan bawaan
        // yang tampil di formulir dan sebelumnya belum disetel tidak
        // disimpan sebagai "sudah disetel": babak itu tetap memakai
        // default satu heat berisi seluruh peserta lolosnya.
        $previousConfig = $setting->bracketConfig();
        $previousLadder = $setting->stageLadder();
        $persistedConfig = $config;
        foreach (self::STAGE_ORDER as $key) {
            if ($key !== 'penyisihan'
                && $setting->bracketStagePerHeat($key) === null
                && (int) $validated['stages'][$key]['per_heat'] === (int) $previousConfig[$key]['per_heat']) {
                unset($persistedConfig[$key]['per_heat']);
            }
        }

        $setting->fill([
            'bracket_config' => $persistedConfig,
            'runners_per_heat' => $config['penyisihan']['per_heat'],
            'qualify_count' => $config['penyisihan']['advance'],
            'stages' => $this->stageFormat($effectiveConfig),
            'semi_finalists' => max(2, $projection['semifinal']['incoming']),
            'finalists' => max(2, (int) $setting->champion_count, $projection['final']['incoming']),
            'scoring_system' => $scheme ?: $setting->scoring_system,
        ])->save();

        // Pengaturan babak yang disimpan langsung menyusun heat penyisihan
        // di belakang layar, jadi tombol eksekusi di bagan bisa langsung
        // dipakai tanpa langkah susun terpisah.
        $this->arrangePenyisihanIfNeeded($event, $setting);

        // Babak yang baru diaktifkan di tengah tangga (misalnya semifinal
        // disetel Normal setelah final sudah terisi) mengambil alih data
        // babak sesudahnya: peserta final mundur menjadi peserta semifinal
        // dan final dikosongkan untuk diisi ulang dari semifinal.
        $this->moveLaterStageDataBackToInsertedStages($event, $setting, $previousLadder);
        $this->rearrangeUnstartedStages($event, $setting, $previousConfig, $config);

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
     * Eksekusi satu heat langsung dari bagan. Hasil tersimpan ke database
     * sama seperti halaman Hari Lomba, dan peserta yang lolos langsung
     * tercatat untuk babak berikutnya.
     */
    public function executeHeat(Request $request, Event $event, EventRaceHeat $heat): RedirectResponse
    {
        abort_unless($this->canManage($request, $event), 403);
        abort_unless($heat->event_id === $event->id, 404);

        $validated = $request->validate([
            'entries' => ['required', 'array'],
            'entries.*.status' => ['required', Rule::in(array_keys(EventRaceEntry::STATUSES))],
            'entries.*.place' => ['nullable', 'integer', 'min:1', 'max:99'],
            'entries.*.points' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'entries.*.time' => ['nullable', 'string', 'max:20'],
        ]);

        $heat->load('entries');
        $entries = $heat->entries->keyBy('id');
        $setting = $event->raceSettingFor($heat->category, $heat->race);
        $system = $setting->bracketSystem() ?? $setting->scoring_system;
        $advance = $this->advanceQuota($heat, $setting, (string) $request->input('stage', ''));
        $nextStage = $setting->stageAfter((string) $heat->stage);

        /** @var array<int, array<string, mixed>> $rows */
        $rows = [];
        /** @var array<int, array{id: int, time_ms: int}> $timerRankings */
        $timerRankings = [];
        /** @var array<int, array{id: int, points: int}> $pointsRankings */
        $pointsRankings = [];
        $fieldSize = max(1, $entries->count());

        // Urutan finis tidak boleh ganda dalam satu heat. Sistem timer
        // menentukan urutan otomatis dari waktu tercepat.
        $usedPlaces = [];
        foreach ($validated['entries'] as $entryId => $row) {
            $entryId = (int) $entryId;
            if (! $entries->has($entryId)) {
                continue;
            }

            $row['place'] = null;
            $row['points'] = null;
            $row['time_ms'] = null;

            if ($row['status'] !== EventRaceEntry::STATUS_FINISHED) {
                $rows[$entryId] = $row;

                continue;
            }

            if ($system === 'timer') {
                $rawTime = trim((string) ($row['time'] ?? ''));
                if ($rawTime === '') {
                    throw ValidationException::withMessages([
                        'entries.'.$entryId.'.time' => 'Isi waktu tercepat untuk atlet yang finis.',
                    ]);
                }

                $timeMs = EventRaceEntry::parseTime($rawTime);
                if ($timeMs === null) {
                    throw ValidationException::withMessages([
                        'entries.'.$entryId.'.time' => 'Waktu harus ditulis sebagai mm:ss.ddd, contoh 1:23.45.',
                    ]);
                }

                $row['time_ms'] = $timeMs;
                $timerRankings[] = ['id' => $entryId, 'time_ms' => $timeMs];
                $rows[$entryId] = $row;

                continue;
            }

            if ($system === 'points') {
                // Sistem poin memakai poin yang diisi panitia langsung,
                // bukan urutan finis. Urutan atlet di heat ini diturunkan
                // dari peringkat poinnya setelah semua baris dibaca.
                $pointsValue = $validated['entries'][$entryId]['points'] ?? null;

                if ($pointsValue !== null && $pointsValue !== '') {
                    $row['points'] = (int) $pointsValue;
                    $pointsRankings[] = ['id' => $entryId, 'points' => (int) $pointsValue];
                } else {
                    // Cadangan lama: poin diturunkan dari urutan finis.
                    $place = (int) ($validated['entries'][$entryId]['place'] ?? 0);
                    if ($place < 1) {
                        return back()->withErrors([
                            'entries.'.$entryId.'.place' => 'Isi poin atau urutan finis untuk atlet yang finis.',
                        ]);
                    }

                    if (isset($usedPlaces[$place])) {
                        return back()->withErrors([
                            'entries.'.$entryId.'.place' => 'Urutan finis sudah dipakai atlet lain di heat ini.',
                        ]);
                    }

                    $usedPlaces[$place] = true;
                    $row['place'] = $place;
                    $row['points'] = $fieldSize - $place + 1;
                }

                if (($row['time'] ?? '') !== '') {
                    $timeMs = EventRaceEntry::parseTime((string) $row['time']);
                    if ($timeMs === null) {
                        throw ValidationException::withMessages([
                            'entries.'.$entryId.'.time' => 'Waktu harus ditulis sebagai mm:ss.ddd, contoh 1:23.45.',
                        ]);
                    }

                    $row['time_ms'] = $timeMs;
                }

                $rows[$entryId] = $row;

                continue;
            }

            // urutan finis mentah diambil dari $validated; output di siapkan
            // setelah validasi agar kolom place tidak ikut ter-reset.
            $place = (int) ($validated['entries'][$entryId]['place'] ?? 0);
            if ($place < 1) {
                return back()->withErrors([
                    'entries.'.$entryId.'.place' => 'Isi urutan finis untuk atlet yang finis.',
                ]);
            }

            if (isset($usedPlaces[$place])) {
                return back()->withErrors([
                    'entries.'.$entryId.'.place' => 'Urutan finis sudah dipakai atlet lain di heat ini.',
                ]);
            }

            $usedPlaces[$place] = true;
            $row['place'] = $place;

            if (($row['time'] ?? '') !== '') {
                $timeMs = EventRaceEntry::parseTime((string) $row['time']);
                if ($timeMs === null) {
                    throw ValidationException::withMessages([
                        'entries.'.$entryId.'.time' => 'Waktu harus ditulis sebagai mm:ss.ddd, contoh 1:23.45.',
                    ]);
                }

                $row['time_ms'] = $timeMs;
            }

            $rows[$entryId] = $row;
        }

        if ($system === 'points' && $pointsRankings !== []) {
            usort($pointsRankings, fn (array $left, array $right): int => [$left['points'] * -1, $left['id']] <=> [$right['points'] * -1, $right['id']]);

            foreach ($pointsRankings as $index => $ranking) {
                if (($rows[$ranking['id']]['place'] ?? null) === null) {
                    $rows[$ranking['id']]['place'] = $index + 1;
                }
            }
        }

        if ($system === 'timer') {
            usort($timerRankings, fn (array $left, array $right): int => [$left['time_ms'], $left['id']] <=> [$right['time_ms'], $right['id']]);

            foreach (array_values($timerRankings) as $index => $ranking) {
                $rows[$ranking['id']]['place'] = $index + 1;
            }
        }

        DB::transaction(function () use ($rows, $entries, $heat, $setting, $system, $advance, $nextStage, $fieldSize): void {
            foreach ($rows as $entryId => $row) {
                /** @var EventRaceEntry|null $entry */
                $entry = $entries->get($entryId);
                if (! $entry instanceof EventRaceEntry) {
                    continue;
                }

                $finished = $row['status'] === EventRaceEntry::STATUS_FINISHED;
                $place = $finished ? (int) ($row['place'] ?? 0) : null;
                $time = $finished ? $row['time_ms'] : null;

                $points = ! $finished || $place === null
                    ? 0
                    : (int) ($row['points'] ?? ($system === 'points' ? $fieldSize - $place + 1 : $place));

                $entry->update([
                    'status' => $row['status'],
                    'place' => $place,
                    'time_ms' => $time,
                    'points' => $points,
                    'is_qualified' => false,
                ]);
            }

            $this->syncStageQualifications($heat->refresh(), $setting, $system, $advance, $nextStage);
            $this->heats->syncHeatStatus($heat->refresh()->load('entries'));
        });

        Cache::forget(ChampionHistory::CACHE_KEY);

        $this->arrangeNextStageFromCurrentResults($event, $heat, $setting, $nextStage);

        return back()->with('status', 'Hasil '.$heat->label.' tersimpan.');
    }

    /**
     * Tandai atlet yang berhak masuk babak berikutnya dari seluruh heat pada
     * babak ini. Kuota lolos dihitung per heat.
     */
    private function syncStageQualifications(
        EventRaceHeat $heat,
        EventCategoryRaceSetting $setting,
        string $system,
        int $advance,
        ?string $nextStage
    ): void {
        $stageHeats = $heat->event?->raceHeats()->where('category', $heat->category)->where('race', $heat->race)->where('stage', $heat->stage)
            ->where('gender', (string) $heat->gender)->with('entries')->get()
            ?? collect();

        if ($stageHeats->isEmpty()) {
            $stageHeats = EventRaceHeat::query()->where('event_id', $heat->event_id)->where('category', $heat->category)
                ->where('race', $heat->race)->where('stage', $heat->stage)->where('gender', (string) $heat->gender)
                ->with('entries')->get();
        }

        /** @var Collection<int, EventRaceEntry> $allEntries */
        $allEntries = collect($stageHeats)->flatMap(fn (EventRaceHeat $stageHeat) => $stageHeat->entries)->values();
        $allIds = $allEntries->pluck('id')->all();
        if ($allIds !== []) {
            EventRaceEntry::query()->whereIn('id', $allIds)->update(['is_qualified' => false]);
        }

        if ($nextStage === null || $allIds === []) {
            return;
        }

        /** @var Collection<int, EventRaceEntry> $finished */
        $finished = $allEntries->filter(fn (EventRaceEntry $entry): bool => $entry->status === EventRaceEntry::STATUS_FINISHED);

        if ($finished->isEmpty()) {
            return;
        }

        $registrationPoints = [];
        $registrationPlaces = [];
        $registrationTimes = [];
        foreach ($finished as $entry) {
            $registrationId = (int) $entry->event_registration_id;
            $registrationPoints[$registrationId] = ($registrationPoints[$registrationId] ?? 0) + (int) $entry->points;
            $registrationPlaces[$registrationId] = min($registrationPlaces[$registrationId] ?? PHP_INT_MAX, (int) ($entry->place ?? PHP_INT_MAX));
            $registrationTimes[$registrationId] = min($registrationTimes[$registrationId] ?? PHP_INT_MAX, (int) ($entry->time_ms ?? PHP_INT_MAX));
        }

        $ranked = match ($system) {
            'points' => $finished->sort(function (EventRaceEntry $left, EventRaceEntry $right) use ($registrationPoints, $registrationPlaces, $registrationTimes): int {
                $leftRegistration = (int) $left->event_registration_id;
                $rightRegistration = (int) $right->event_registration_id;

                return [
                    $registrationPoints[$leftRegistration] * -1,
                    $registrationPlaces[$leftRegistration],
                    $registrationTimes[$leftRegistration],
                    $leftRegistration,
                ] <=> [
                    $registrationPoints[$rightRegistration] * -1,
                    $registrationPlaces[$rightRegistration],
                    $registrationTimes[$rightRegistration],
                    $rightRegistration,
                ];
            })->values(),
            'timer' => $finished->sortBy([
                fn (EventRaceEntry $entry): int => (int) ($entry->time_ms ?? PHP_INT_MAX),
                fn (EventRaceEntry $entry): int => (int) ($entry->place ?? PHP_INT_MAX),
                fn (EventRaceEntry $entry): int => (int) $entry->id,
            ])->values(),
            default => $finished->sort(function (EventRaceEntry $left, EventRaceEntry $right) use ($registrationPoints, $registrationPlaces, $registrationTimes): int {
                $leftRegistration = (int) $left->event_registration_id;
                $rightRegistration = (int) $right->event_registration_id;

                return [
                    $registrationPoints[$leftRegistration],
                    $registrationPlaces[$leftRegistration],
                    $registrationTimes[$leftRegistration],
                    $leftRegistration,
                ] <=> [
                    $registrationPoints[$rightRegistration],
                    $registrationPlaces[$rightRegistration],
                    $registrationTimes[$rightRegistration],
                    $rightRegistration,
                ];
            })->values(),
        };

        // Satu peserta tidak perlu memajukan diri lebih dari satu kali.
        $ranked = $ranked->unique(fn (EventRaceEntry $entry): int => (int) $entry->event_registration_id)->values();

        $seats = max(1, count($stageHeats)) * max(1, $advance);
        $winnerIds = $ranked->take($seats)->pluck('id')->all();

        if ($winnerIds !== []) {
            EventRaceEntry::query()->whereIn('id', $winnerIds)->update(['is_qualified' => true]);
        }
    }

    /** Kuota lolos heat ini, mengikuti pengaturan babak pada bagan. */
    private function advanceQuota(EventRaceHeat $heat, EventCategoryRaceSetting $setting, string $stageKey): int
    {
        $config = $setting->bracketConfig();
        $key = $stageKey !== '' ? $stageKey : match ($heat->stage) {
            'qualification' => 'perempatfinal',
            'perempatfinal' => 'perempatfinal',
            'semi_final' => 'semifinal',
            'final' => 'final',
            default => 'penyisihan',
        };

        $advance = (int) ($config[$key]['advance'] ?? $config['penyisihan']['advance'] ?? $setting->qualify_count);

        return max(1, $advance);
    }

    /**
     * Susun heat penyisihan otomatis dari pengaturan babak yang tersimpan.
     * Dipakai saat pengaturan disimpan, bagan dirilis, dan saat pengelola
     * membuka bagan yang sudah dirilis tetapi heat-nya belum pernah
     * tersusun. Bila peserta belum ada atau hasil sudah tersimpan, susunan
     * yang ada tidak disentuh.
     */
    private function arrangePenyisihanIfNeeded(Event $event, EventCategoryRaceSetting $setting): void
    {
        if ($this->heats->entrantsFor($event, $setting->category, $setting->race)->isEmpty()) {
            return;
        }

        if ($this->heats->hasResults($event, $setting)) {
            return;
        }

        $this->heats->buildHeats($event, $setting);
    }

    /**
     * Babak yang baru diaktifkan di tengah tangga setelah data terlanjur
     * tersusun di babak sesudahnya menarik data itu mundur: peserta babak
     * sesudahnya menjadi peserta babak yang baru, dan babak sesudahnya
     * dikosongkan untuk diisi ulang dari babak barunya. Contoh: semifinal
     * disetel Normal setelah final terisi, maka peserta final mundur
     * menjadi peserta semifinal. Berlaku sama untuk perempat final, dan
     * bila beberapa babak disisipkan sekaligus, tiap babak bergeser mundur
     * satu tahap berurutan dari babak yang paling baru disisipkan.
     */
    private function moveLaterStageDataBackToInsertedStages(
        Event $event,
        EventCategoryRaceSetting $setting,
        array $previousLadder,
    ): void {
        $newLadder = $setting->stageLadder();

        $insertedIndexes = [];
        foreach ($newLadder as $index => $stage) {
            if (! in_array($stage, $previousLadder, true)) {
                $insertedIndexes[] = $index;
            }
        }

        if ($insertedIndexes === []) {
            return;
        }

        // Tahap terakhir yang baru ditambahkan tidak punya babak sesudahnya
        // untuk ditarik mundur; susun langsung dari hasil tahap sebelumnya
        // bila sudah ada yang finis.
        $lastIndex = count($newLadder) - 1;
        if (in_array($lastIndex, $insertedIndexes, true)) {
            $this->heats->advance($event, $setting, $newLadder[$lastIndex]);
        }

        $earliestInserted = min($insertedIndexes);
        for ($index = $earliestInserted; $index < $lastIndex; $index++) {
            $this->moveStageEntriesBack($event, $setting, $newLadder[$index], $newLadder[$index + 1]);
        }
    }

    /**
     * Babak lanjutan yang mode/orang-per-heat-nya baru diubah dan belum
     * punya hasil disusun ulang dari hasil babak sebelumnya, memakai ukuran
     * heat yang baru. Babak sesudahnya yang belum dijalankan dikosongkan
     * supaya ikut tersusun ulang dari hasil yang baru; babak yang sudah
     * punya hasil tidak disentuh sama sekali.
     *
     * @param  array<string, array{mode: string, per_heat: int, advance: int}>  $previousConfig
     * @param  array<string, array{mode: string, per_heat: int, advance: int}>  $config
     */
    private function rearrangeUnstartedStages(Event $event, EventCategoryRaceSetting $setting, array $previousConfig, array $config): void
    {
        $stageNames = [
            'perempatfinal' => 'perempatfinal',
            'semifinal' => 'semi_final',
            'final' => 'final',
        ];

        $ladder = $setting->stageLadder();
        $firstChangedIndex = null;

        foreach ($stageNames as $key => $stage) {
            $changed = $previousConfig[$key]['mode'] !== $config[$key]['mode']
                || $previousConfig[$key]['per_heat'] !== $config[$key]['per_heat'];

            if (! $changed) {
                continue;
            }

            $index = array_search($stage, $ladder, true);
            if ($index !== false && ($firstChangedIndex === null || $index < $firstChangedIndex)) {
                $firstChangedIndex = $index;
            }
        }

        if ($firstChangedIndex === null) {
            return;
        }

        $scope = array_slice($ladder, $firstChangedIndex);
        $heats = $event->raceHeats()
            ->where('category', $setting->category)
            ->where('race', $setting->race)
            ->whereIn('stage', $scope)
            ->with('entries')
            ->get();

        // Hasil yang tersimpan adalah bukti perlombaan: bila sudah ada,
        // susunan lama dibiarkan dan panitia harus me-reset bila ingin
        // menyusun ulang dari awal.
        if ($heats->contains(fn (EventRaceHeat $heat): bool => $heat->hasResults())) {
            return;
        }

        // Babak sesudahnya dikosongkan; pesertanya tersusun lagi otomatis
        // dari hasil babak sebelumnya begitu ada yang finis.
        $laterHeatIds = $heats->whereIn('stage', array_slice($scope, 1))->pluck('id');
        if ($laterHeatIds->isNotEmpty()) {
            EventRaceEntry::whereIn('event_race_heat_id', $laterHeatIds)->delete();
            EventRaceHeat::whereIn('id', $laterHeatIds)->delete();
        }

        // Susun ulang babak yang berubah dengan ukuran heat yang baru.
        $this->heats->advance($event, $setting, $scope[0]);
    }

    /**
     * Pindahkan peserta satu babak (sumber) menjadi peserta babak
     * sebelumnya (tujuan): entry sumber dihapus bersama heat-nya, lalu
     * heat tujuan baru dibuat dari registrasi yang sama per gender,
     * berstatus menunggu. Hasil lama di babak sumber ikut terhapus karena
     * babak itu harus dilombakan ulang setelah babak barunya.
     */
    private function moveStageEntriesBack(
        Event $event,
        EventCategoryRaceSetting $setting,
        string $targetStage,
        string $sourceStage,
    ): void {
        $sourceHeats = $event->raceHeats()
            ->where('category', $setting->category)
            ->where('race', $setting->race)
            ->where('stage', $sourceStage)
            ->with('entries.registration')
            ->orderBy('number')
            ->get();

        if ($sourceHeats->isEmpty()) {
            return;
        }

        /** @var array<string, array<int, EventRegistration>> $cohorts */
        $cohorts = [];
        $seen = [];
        foreach ($sourceHeats as $sourceHeat) {
            $gender = (string) $sourceHeat->gender;
            foreach ($sourceHeat->entries->sortBy('lane') as $entry) {
                $registration = $entry->registration;
                if ($registration === null || isset($seen[$gender][$registration->id])) {
                    continue;
                }

                $seen[$gender][$registration->id] = true;
                $cohorts[$gender][] = $registration;
            }
        }

        $cohorts = array_filter($cohorts);
        if ($cohorts === []) {
            return;
        }

        $stageKey = match ($targetStage) {
            'perempatfinal' => 'perempatfinal',
            'semi_final' => 'semifinal',
            'final' => 'final',
            default => 'penyisihan',
        };
        $explicitPerHeat = $setting->bracketStagePerHeat($stageKey);
        $stageLabel = EventRaceHeat::STAGES[$targetStage] ?? ucfirst($targetStage);

        DB::transaction(function () use ($event, $setting, $targetStage, $sourceStage, $cohorts, $explicitPerHeat, $stageLabel): void {
            $event->raceHeats()
                ->where('category', $setting->category)
                ->where('race', $setting->race)
                ->where('stage', $targetStage)
                ->delete();
            $event->raceHeats()
                ->where('category', $setting->category)
                ->where('race', $setting->race)
                ->where('stage', $sourceStage)
                ->delete();

            foreach ($cohorts as $gender => $registrations) {
                $perHeat = max(1, $explicitPerHeat ?? count($registrations));

                if ($setting->opponent_scope === 'same_club') {
                    $byClub = [];
                    foreach ($registrations as $registration) {
                        $byClub[trim((string) ($registration->club_name ?? '')) ?: '__without_club__'][] = $registration;
                    }
                    $chunks = array_values(array_map(
                        fn (array $rows): array => array_chunk($rows, $perHeat),
                        array_values($byClub),
                    ));
                    $chunks = array_merge([], ...$chunks);
                } else {
                    $chunks = array_chunk($registrations, $perHeat);
                }

                $group = $event->raceGroups()
                    ->where('category', $setting->category)
                    ->where('race', $setting->race)
                    ->where('gender', $gender)
                    ->where('stage', $targetStage)
                    ->orderBy('number')
                    ->first()
                    ?? EventRaceGroup::create([
                        'event_id' => $event->id,
                        'category' => $setting->category,
                        'race' => $setting->race,
                        'gender' => $gender,
                        'stage' => $targetStage,
                        'number' => 1,
                    ]);

                $number = 0;
                foreach ($chunks as $chunk) {
                    $number++;
                    $heat = EventRaceHeat::create([
                        'event_id' => $event->id,
                        'event_race_group_id' => $group->id,
                        'category' => $setting->category,
                        'race' => $setting->race,
                        'gender' => $gender,
                        'stage' => $targetStage,
                        'number' => $number,
                        'label' => $stageLabel.' '.$number,
                        'status' => 'draft',
                        'lanes_count' => count($chunk),
                    ]);

                    foreach (array_values($chunk) as $index => $registration) {
                        EventRaceEntry::create([
                            'event_race_heat_id' => $heat->id,
                            'event_id' => $event->id,
                            'event_registration_id' => $registration->id,
                            'category' => $setting->category,
                            'race' => $setting->race,
                            'gender' => in_array((string) $registration->gender, ['male', 'female'], true)
                                ? (string) $registration->gender
                                : 'unknown',
                            'lane' => $index + 1,
                            'status' => EventRaceEntry::STATUS_PENDING,
                        ]);
                    }
                }
            }
        });
    }

    /**
     * Susun tahap berikutnya otomatis dari hasil tahap ini yang sudah
     * masuk, setiap kali ada heat yang dieksekusi dari bagan. Dengan ini
     * atlet yang sudah lolos langsung terlihat di kolom babak berikutnya
     * tanpa menunggu seluruh heat (dan seluruh gender) selesai. Penyusunan
     * ulang aman selama tahap berikutnya belum punya hasil; begitu tahap
     * berikutnya mulai dieksekusi, susunannya tidak disentuh lagi.
     * Pengaturan babak yang tersimpan menentukan peserta dan ukuran heat
     * tahap berikutnya; tidak ada tombol susun terpisah yang perlu ditekan.
     */
    private function arrangeNextStageFromCurrentResults(
        Event $event,
        EventRaceHeat $heat,
        EventCategoryRaceSetting $setting,
        ?string $nextStage,
    ): void {
        if ($nextStage === null) {
            return;
        }

        $nextStageStarted = $event->raceHeats()
            ->where('category', $heat->category)
            ->where('race', $heat->race)
            ->where('stage', $nextStage)
            ->with('entries')
            ->get()
            ->contains(fn (EventRaceHeat $nextHeat): bool => $nextHeat->entries->contains(
                fn (EventRaceEntry $entry): bool => ! $entry->isAwaitingRace()
            ));
        if ($nextStageStarted) {
            return;
        }

        $this->heats->advance($event, $setting, $nextStage);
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

        if ($release) {
            // Merilis bagan sekaligus menyusun heat penyisihan dari
            // pengaturan yang tersimpan, supaya tombol eksekusi langsung
            // muncul di bagan tanpa langkah susun terpisah.
            $this->arrangePenyisihanIfNeeded($event, $setting);
        }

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
     * @return Collection<int, array{bib: ?string, name: string, registration_id: int}>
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
                'registration_id' => (int) $registration->id,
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
    private function projection(int $entrants, array $config, ?EventCategoryRaceSetting $setting = null): array
    {
        $projection = [];
        $pool = max(0, $entrants);
        $stopped = false;

        foreach (self::STAGE_ORDER as $key) {
            $stage = $config[$key];
            $mode = $stopped ? 'skip' : $stage['mode'];
            $perHeat = max(1, (int) $stage['per_heat']);

            // Babak lanjutan yang orang-per-heat-nya belum disetel panitia
            // menampung seluruh pesertanya dalam satu heat secara default
            // (misalnya 9 peserta lolos -> 1 heat), sama seperti penyusunan
            // babak berikutnya di RaceHeatBuilder.
            if ($setting !== null && $key !== 'penyisihan' && $setting->bracketStagePerHeat($key) === null) {
                $perHeat = max(1, $pool);
            }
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
     * @param  Collection<int, array{bib: ?string, name: string, registration_id: ?int, entry_id: ?int}>  $athletes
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

            // Babak yang dilewati tidak menggambar kotak heat sama sekali;
            // yang dilihat peserta hanya kartu pengaturannya. Bila heat asli
            // sudah tersusun, ukuran kotak mengikuti heat asli supaya atlet
            // tampil di heat yang benar dan tombol eksekusinya menunjuk
            // formulir heat yang benar; atlet yang belum masuk heat mana pun
            // ditambahkan sebagai kotak proyeksi di akhir.
            $sizes = $info['mode'] === 'skip' ? [] : $this->heatSizes($total, $info['per_heat']);
            if ($info['mode'] !== 'skip') {
                $actualSizes = $this->actualHeatSizes($key, $heats);
                if ($actualSizes !== []) {
                    $extra = max(0, $source->count() - array_sum($actualSizes));
                    $sizes = array_merge($actualSizes, $this->heatSizes($extra, $info['per_heat']));
                }
            }
            $boxes = $sizes === [] ? [] : $this->heatBoxes($sizes, $source, $info);
            $boxes = $this->withActualHeats($boxes, $key, $heats);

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
                'summary' => $info['mode'] === 'skip'
                    ? $info['incoming'].' peserta diteruskan tanpa babak'
                    : $info['heats'].' heat · '.$info['incoming'].' peserta → '.$info['advancing'].' lolos',
                'heats' => $boxes,
            ];
        }

        return $columns;
    }

    /**
     * Heat asli satu tahap bagan, diurutkan mengikuti nomor heat.
     *
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return Collection<int, EventRaceHeat>
     */
    private function actualStageHeats(string $key, Collection $heats): Collection
    {
        $stage = match ($key) {
            'penyisihan' => 'heat',
            'perempatfinal' => 'perempatfinal',
            'semifinal' => 'semi_final',
            'final' => 'final',
            default => '__none__',
        };

        $actual = collect($heats->get($stage, collect())->sortBy('number')->values());

        if ($key === 'penyisihan' && $actual->isEmpty()) {
            $actual = collect($heats->get('qualification', collect())->sortBy('number')->values());
        }

        return $actual;
    }

    /**
     * Jumlah peserta tiap heat asli, sejajar dengan urutan heat asli.
     *
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return array<int, int>
     */
    private function actualHeatSizes(string $key, Collection $heats): array
    {
        return $this->actualStageHeats($key, $heats)
            ->map(fn (EventRaceHeat $heat): int => $heat->entries->count())
            ->values()
            ->all();
    }

    /**
     * Tambahkan id heat dan baris peserta asli untuk form eksekusi.
     *
     * @param  array<int, array<string, mixed>>  $boxes
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return array<int, array<string, mixed>>
     */
    private function withActualHeats(array $boxes, string $key, Collection $heats): array
    {
        $actual = $this->actualStageHeats($key, $heats);

        foreach ($boxes as $index => &$box) {
            /** @var EventRaceHeat|null $heat */
            $heat = $actual->get($index);
            $box['id'] = $heat?->id;
            $box['done'] = $heat instanceof EventRaceHeat && $heat->hasResults();
            $box['execution_slots'] = [];

            if (! $heat instanceof EventRaceHeat) {
                continue;
            }

            foreach ($heat->entries->sortBy('lane')->values() as $entryIndex => $entry) {
                /** @var EventRaceEntry $entry */
                $box['execution_slots'][] = [
                    'number' => $entryIndex + 1,
                    'entry_id' => (int) $entry->id,
                    'name' => (string) ($entry->registration?->participant_name ?? 'Peserta'),
                    'bib' => $this->bib($entry->registration?->bib_number),
                    'status' => $entry->status,
                    'place' => $entry->place,
                    'points' => (int) $entry->points,
                    'time' => $entry->time_ms ? EventRaceEntry::formatTime($entry->time_ms) : '',
                ];
            }
        }
        unset($box);

        return $boxes;
    }

    /**
     * Nama yang mengisi tiap slot: atlet berkategori pada penyisihan, lalu
     * hasil babak yang sudah tersusun pada tahap berikutnya.
     *
     * @param  Collection<int, array{bib: ?string, name: string, registration_id: int}>  $athletes
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return Collection<int, array{bib: ?string, name: string, qualified: bool, place: ?int, registration_id: ?int, entry_id: ?int, status: string, time: string, points: int}>
     */
    private function sourceRows(string $key, Collection $athletes, Collection $heats): Collection
    {
        $actual = $this->stageRows($key, $heats);

        if ($key !== 'penyisihan' || $athletes->isEmpty()) {
            return $actual;
        }

        if ($actual->isNotEmpty()) {
            // Heat asli sudah tersusun: urutannya (nomor heat, lalu lane)
            // dipakai apa adanya. Mengurutkan ulang atlet per BIB akan
            // menaruh atlet di heat yang salah dan membuat tombol cepatnya
            // menunjuk formulir heat lain. Atlet yang belum masuk heat mana
            // pun tetap didaftarkan sekali di akhir, tanpa entry.
            $enteredIds = $actual
                ->pluck('registration_id')
                ->filter(fn (mixed $id): bool => $id !== null)
                ->map(fn (mixed $id): int => (int) $id)
                ->flip();

            $notEntered = $athletes
                ->filter(fn (array $athlete): bool => ! $enteredIds->has((int) ($athlete['registration_id'] ?? 0)))
                ->map(fn (array $athlete): array => [
                    'bib' => $athlete['bib'],
                    'name' => $athlete['name'],
                    'registration_id' => $athlete['registration_id'] ?? null,
                    'entry_id' => null,
                    'qualified' => false,
                    'place' => null,
                    'status' => 'pending',
                    'time' => '',
                    'points' => 0,
                ])
                ->values();

            return $actual->values()->concat($notEntered)->values();
        }

        // Belum ada heat tersusun: seluruh atlet berkategori tetap tampil
        // sekali, mengikuti urutan BIB dari daftar atlet.
        return $athletes
            ->map(fn (array $athlete): array => [
                'bib' => $athlete['bib'],
                'name' => $athlete['name'],
                'registration_id' => $athlete['registration_id'] ?? null,
                'entry_id' => null,
                'qualified' => false,
                'place' => null,
                'status' => 'pending',
                'time' => '',
                'points' => 0,
            ])
            ->values();
    }

    /**
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return Collection<int, array{bib: ?string, name: string, qualified: bool, place: ?int, registration_id: ?int, entry_id: ?int, status: string, time: string, points: int}>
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
                'registration_id' => (int) $entry->event_registration_id,
                'entry_id' => (int) $entry->id,
                'qualified' => (bool) $entry->is_qualified,
                'place' => $entry->place,
                'status' => (string) $entry->status,
                'time' => $entry->time_ms ? EventRaceEntry::formatTime($entry->time_ms) : '',
                'time_ms' => $entry->time_ms !== null ? (int) $entry->time_ms : null,
                'points' => (int) $entry->points,
            ])
            ->values();
    }

    /**
     * @param  array<int, int>  $sizes
     * @param  Collection<int, array{bib: ?string, name: string, qualified: bool, place: ?int, registration_id: ?int, entry_id: ?int, status: string, time: string, points: int}>  $source
     * @param  array{mode: string, per_heat: int, advance: int, incoming: int, heats: int, advancing: int}  $info
     * @return array<int, array{label: string, quota: string, slots: array<int, array{number: int, bib: ?string, name: string, qualified: bool, empty: bool, place: ?int, registration_id: ?int, entry_id: ?int, status: string, time: string, points: int}>}>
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
                    'registration_id' => $row['registration_id'] ?? null,
                    'entry_id' => $row['entry_id'] ?? null,
                    'status' => (string) ($row['status'] ?? 'pending'),
                    'time' => (string) ($row['time'] ?? ''),
                    'points' => (int) ($row['points'] ?? 0),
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
     * Podium juara diambil dari babak terakhir yang dijalankan pada tangga
     * babak: final biasa, atau babak mana pun yang diatur "langsung podium".
     * Kursi tetap tampil kosong sampai pemenangnya ada.
     *
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return array<int, array{rank: int, bib: ?string, name: string, empty: bool}>
     */
    private function podium(EventCategoryRaceSetting $setting, Collection $heats): array
    {
        $ladder = $setting->stageLadder();
        $lastStage = $ladder[array_key_last($ladder)] ?? 'heat';

        $stageKey = match ($lastStage) {
            'perempatfinal' => 'perempatfinal',
            'semi_final' => 'semifinal',
            'final' => 'final',
            default => 'penyisihan',
        };

        $configKey = match ($lastStage) {
            'perempatfinal' => 'perempatfinal',
            'semi_final' => 'semifinal',
            'final' => 'final',
            default => 'penyisihan',
        };

        $stageMode = (string) ($setting->bracketConfig()[$configKey]['mode'] ?? 'normal');
        if ($stageMode === 'podium') {
            return $this->podiumFromEveryHeat($setting, $stageKey, $heats);
        }

        $system = $setting->bracketSystem() ?? (string) $setting->scoring_system;

        // Babak terakhir bisa terdiri dari beberapa heat, jadi peringkat
        // disusun lintas heat memakai aturan sistem nilai yang aktif.
        $rows = $this->stageRows($stageKey, $heats)
            ->filter(fn (array $row): bool => $row['place'] !== null)
            ->unique(fn (array $row): int => (int) $row['registration_id'])
            ->sort(function (array $left, array $right) use ($system): int {
                $leftTime = $left['time_ms'] ?? PHP_INT_MAX;
                $rightTime = $right['time_ms'] ?? PHP_INT_MAX;
                $leftPlace = $left['place'] ?? PHP_INT_MAX;
                $rightPlace = $right['place'] ?? PHP_INT_MAX;

                return match ($system) {
                    'timer' => [$leftTime, $leftPlace, $left['registration_id']]
                        <=> [$rightTime, $rightPlace, $right['registration_id']],
                    'points' => [-$left['points'], $leftPlace, $leftTime, $left['registration_id']]
                        <=> [-$right['points'], $rightPlace, $rightTime, $right['registration_id']],
                    default => [$leftPlace, $leftTime, $left['registration_id']]
                        <=> [$rightPlace, $rightTime, $right['registration_id']],
                };
            })
            ->values();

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
     * Pada mode "langsung podium" setiap heat menentukan podiumnya sendiri.
     * Semua atlet yang finis di peringkat yang sama (misalnya juara 1 di
     * masing-masing heat penyisihan) masuk ke peringkat podium yang sama.
     * Sortir global tidak dipakai karena akan menggeser juara heat kedua
     * ke peringkat berikutnya hanya karena waktunya lebih lambat.
     *
     * @param  Collection<string, Collection<int, EventRaceHeat>>  $heats
     * @return array<int, array{rank: int, bib: ?string, name: string, empty: bool}>
     */
    private function podiumFromEveryHeat(EventCategoryRaceSetting $setting, string $stageKey, Collection $heats): array
    {
        $championCount = max(1, (int) $setting->champion_count);

        $rows = $this->stageRows($stageKey, $heats)
            ->filter(fn (array $row): bool => $row['place'] !== null && (int) $row['place'] <= $championCount)
            ->unique(fn (array $row): int => (int) $row['registration_id'])
            ->sortBy(fn (array $row): array => [
                (int) $row['place'],
                $row['time_ms'] ?? PHP_INT_MAX,
                (int) $row['registration_id'],
            ])
            ->values();

        $podium = [];

        foreach (range(1, $championCount) as $rank) {
            $winners = $rows->filter(fn (array $row): bool => (int) $row['place'] === $rank);

            if ($winners->isEmpty()) {
                $podium[] = ['rank' => $rank, 'bib' => null, 'name' => '', 'empty' => true];

                continue;
            }

            foreach ($winners as $winner) {
                $podium[] = [
                    'rank' => $rank,
                    'bib' => $winner['bib'],
                    'name' => $winner['name'],
                    'empty' => false,
                ];
            }
        }

        return $podium;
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
