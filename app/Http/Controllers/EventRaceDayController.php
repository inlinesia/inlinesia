<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use App\Models\EventRaceEntry;
use App\Models\EventRaceGroup;
use App\Models\EventRaceHeat;
use App\Models\Sponsor;
use App\Services\ChampionHistory;
use App\Services\RaceDaySchedule;
use App\Services\RaceHeatBuilder;
use App\Services\RaceStandings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventRaceDayController extends Controller
{
    public function __construct(
        private readonly RaceHeatBuilder $heats,
        private readonly RaceStandings $standings,
        private readonly RaceDaySchedule $schedule,
    ) {}

    /**
     * Halaman hari lomba: daftar grup yang sudah disusun di halaman atur
     * perlombaan, tombol "Siapkan peserta" per grup, dan tombol hasil per
     * lane. Tombol hasil hanya muncul setelah grup disiapkan, supaya
     * tampilan umum bisa menandai grup mana yang sedang berjalan.
     *
     * Grup dibagi per kategori sekaligus mata lomba, karena atlet yang
     * memilih dua mata lomba tidak mungkin balapan bersamaan.
     */
    public function show(Request $request, Event $event): View
    {
        $isAdmin = $this->authorizeManager($request, $event);

        return view('verified.events.race.day', [
            'isAdmin' => $isAdmin,
            ...$this->dayData($request, $event),
            'hideSidebar' => true,
        ]);
    }

    /**
     * Halaman hari lomba versi React: data, tab kategori/mata lomba, grup,
     * babak, dan papan hasil sama dengan versi Blade. Semua form hasil
     * (siapkan grup, simpan hasil babak, tunda, susun tahap) tetap POST/PATCH
     * ke endpoint Laravel yang sama.
     */
    public function reactShow(Request $request, Event $event): View
    {
        $isAdmin = $this->authorizeManager($request, $event);
        $data = $this->dayData($request, $event);
        $setting = $data['setting'];
        $errors = session('errors')?->getBag('default');

        return view('react.event-race-day', [
            'reactEventRaceDayProps' => [
                'isAdmin' => $isAdmin,
                'event' => [
                    'id' => $event->id,
                    'name' => $event->name,
                    'startDate' => $event->start_date->format('d/m/Y'),
                    'venue' => $event->venue,
                ],
                'categories' => $data['categories'],
                'races' => $data['races'],
                'category' => $data['category'],
                'race' => $data['race'],
                'entrants' => $data['entrants'],
                'released' => $setting->isReleased(),
                'format' => [
                    'race' => $data['race'],
                    'runnersPerHeat' => $setting->effectiveRunnersPerHeat($data['entrants']),
                    'athletesPerGroup' => $setting->effectiveAthletesPerGroup($data['entrants']),
                    'qualifyCount' => $setting->qualify_count,
                    'scoringLabel' => $setting->scoringLabel(),
                    'stageLabel' => $setting->stageLabel(),
                    'opponentLabel' => $setting->opponentLabel(),
                    'championCount' => $setting->champion_count,
                    'decidingStage' => $setting->decidingStage(),
                    'usesPoints' => $setting->usesPoints(),
                ],
                'stageMeta' => $data['stageMeta'],
                'groups' => $data['groups']->map(function (EventRaceGroup $group) use ($event, $setting): array {
                    $status = $group->status();
                    $isPrepared = $group->isPrepared();

                    return [
                        'id' => $group->id,
                        'label' => $group->label(),
                        'stage' => $group->stage,
                        'stageLabel' => $group->stageLabel(),
                        'status' => $status,
                        'statusLabel' => $group->statusLabel(),
                        'running' => $status === EventRaceGroup::RUNNING,
                        'isPrepared' => $isPrepared,
                        'athleteCount' => $group->heats->sum(fn ($heat): int => $heat->entries->count()),
                        'heatCount' => $group->heats->count(),
                        'prepareUrl' => route('owner.events.race.group.prepare', [$event, $group]),
                        'heats' => $group->heats->map(function (EventRaceHeat $heat) use ($event, $setting, $isPrepared): array {
                            $entries = $heat->entries->sortBy('lane')->values();
                            $maxPlace = max(1, $entries->count());
                            $isDeciding = $heat->stage === $setting->decidingStage();

                            return [
                                'id' => $heat->id,
                                'label' => $heat->label ?? $heat->stageLabel().' '.$heat->number,
                                'stage' => $heat->stage,
                                'status' => $heat->status,
                                'statusLabel' => $heat->statusLabel(),
                                'finishedAt' => $heat->status === 'done' ? $heat->finished_at?->format('H:i') : null,
                                'editable' => $isPrepared,
                                'updateUrl' => route('owner.events.race.heat.update', [$event, $heat]),
                                'entries' => $entries->map(function (EventRaceEntry $entry) use ($event, $setting, $isDeciding): array {
                                    $registration = $entry->registration;
                                    $isFinished = $entry->status === EventRaceEntry::STATUS_FINISHED;

                                    return [
                                        'id' => $entry->id,
                                        'lane' => $entry->lane,
                                        'name' => $registration?->participant_name ?? 'Peserta tidak ditemukan',
                                        'club' => trim((string) ($registration?->club_name)) ?: 'Tanpa klub',
                                        'status' => $entry->status,
                                        'statusLabel' => $entry->statusLabel(),
                                        'place' => $isFinished ? $entry->place : null,
                                        'time' => EventRaceEntry::formatTime($entry->time_ms),
                                        'note' => $entry->note,
                                        'isQualified' => (bool) $entry->is_qualified,
                                        'isChampion' => $isDeciding && $isFinished && $entry->place !== null && $entry->place <= $setting->champion_count,
                                        'championPlace' => $entry->place,
                                        'isFinished' => $isFinished,
                                        'postponeUrl' => route('owner.events.race.entry.postpone', [$event, $entry]),
                                    ];
                                })->all(),
                            ];
                        })->all(),
                    ];
                })->all(),
                'standings' => $data['standings'],
                'entryStatuses' => EventRaceEntry::STATUSES,
                'raceOrderUrl' => route('events.race.order', $event),
                'bracketUrl' => route('owner.events.race.bracket', ['event' => $event, 'kategori' => $data['category'], 'mata_lomba' => $data['race']]),
                'dayUrl' => route('owner.events.race.day', $event),
                'advanceUrl' => route('owner.events.race.advance', $event),
                'statusMessage' => session('status'),
                'warnings' => session('warnings', []),
                'validationErrors' => $errors?->all() ?? [],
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
                    'isAdmin' => $isAdmin,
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
                    'bladeDay' => route('owner.events.race.day', $event),
                ],
            ],
        ]);
    }

    /**
     * Data hari lomba yang dipakai bersama oleh tampilan Blade dan React.
     *
     * @return array<string, mixed>
     */
    private function dayData(Request $request, Event $event): array
    {

        $categories = $this->categories($event);
        abort_if($categories === [], 404, 'Belum ada kategori yang bisa dilombakan.');

        $category = $request->query('kategori');
        $category = is_string($category) && in_array($category, $categories, true) ? $category : $categories[0];

        $races = $event->racesForCategory($category);
        abort_if($races === [], 404, 'Kategori ini belum punya mata lomba.');

        $race = $request->query('mata_lomba');
        $race = is_string($race) && in_array($race, $races, true) ? $race : $races[0];

        $setting = $event->raceSettingFor($category, $race);

        $groups = $this->groupsFor($event, $setting);

        $entrants = $this->heats->entrantsFor($event, $category, $race)->count();

        return [
            'event' => $event,
            'categories' => $categories,
            'races' => $races,
            'category' => $category,
            'race' => $race,
            'setting' => $setting,
            'groups' => $groups,
            // Tahap setelah babak awal dihitung dari tangga format, jadi
            // halaman ini menyesuaikan sendiri saat panitia mengganti format.
            'stageMeta' => $this->stageMeta($event, $setting),
            'entrants' => $entrants,
            'standings' => $this->standings->forCategory($event, $setting),
        ];
    }

    /** Susun ulang urutan lomba satu kategori dan mata lomba. */
    public function buildHeats(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeManager($request, $event);

        $setting = $this->settingFor($request, $event);
        $result = $this->heats->buildHeats($event, $setting);

        $status = $result['created'] > 0
            ? $result['groups'].' grup dan '.$result['heats'].' babak dibuat berisi '.$result['created'].' atlet untuk '.$setting->category.' · '.$setting->race.'.'
            : 'Urutan lomba belum bisa disusun.';

        return back()->with('status', $status)->with('warnings', $result['warnings']);
    }

    /** Hapus seluruh susunan dan hasil pada satu kategori + mata lomba. */
    public function resetHeats(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeManager($request, $event);

        $setting = $this->settingFor($request, $event);
        $this->heats->resetArrangement($event, $setting);

        return back()->with('status', 'Seluruh susunan dan hasil untuk '.$setting->category.' · '.$setting->race.' dihapus.');
    }

    /**
     * Siapkan satu grup untuk dilombakan: setelah tombol ini ditekan,
     * tampilan umum menandai grup sedang berjalan dan tombol hasil
     * (Menang / Tidak muncul / DNF / DSQ / Ulangi / Tunda) muncul.
     */
    public function prepareGroup(Request $request, Event $event, EventRaceGroup $group): RedirectResponse
    {
        $this->authorizeManager($request, $event);

        abort_unless($group->event_id === $event->id, 404);
        abort_if($group->heats->isEmpty(), 422, 'Grup ini belum punya babak untuk disiapkan.');

        $group->update(['started_at' => $group->started_at ?? now()]);

        return back()->with('status', $group->label().' '.$group->stageLabel().' disiapkan. Tombol hasil sekarang terbuka.');
    }

    /**
     * Tunda satu atlet: dia dipindahkan ke urutan paling akhir pada kategori
     * dan mata lomba yang sama, dan seluruh atlet di belakangnya maju.
     */
    public function postpone(Request $request, Event $event, EventRaceEntry $entry): RedirectResponse
    {
        $this->authorizeManager($request, $event);

        abort_unless($entry->event_id === $event->id, 404);

        $result = $this->heats->postpone($event, $entry);

        return back()->with('status', $result['message']);
    }

    /**
     * Simpan hasil satu babak: siapa finis di urutan berapa, siapa yang tidak
     * muncul, tidak menyelesaikan, atau diskualifikasi.
     */
    public function updateHeat(Request $request, Event $event, EventRaceHeat $heat): RedirectResponse
    {
        $this->authorizeManager($request, $event);

        abort_unless($heat->event_id === $event->id, 404);

        $validated = $request->validate([
            'entries' => ['required', 'array'],
            'entries.*.status' => ['required', Rule::in(array_keys(EventRaceEntry::STATUSES))],
            'entries.*.place' => ['nullable', 'integer', 'min:1', 'max:99'],
            'entries.*.time' => ['nullable', 'string', 'max:20'],
            'entries.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $setting = $event->raceSettingFor($heat->category, $heat->race);
        $heat->load('entries');

        $entries = $heat->entries->keyBy('id');

        // Urutan finis harus unik dalam satu babak; kalau tidak, komite
        // tidak tahu siapa yang lebih dulu sampai garis.
        $places = [];
        foreach ($validated['entries'] as $entryId => $row) {
            if (! $entries->has((int) $entryId)) {
                continue;
            }

            if ($row['status'] === EventRaceEntry::STATUS_FINISHED && ($row['place'] ?? '') === '') {
                throw ValidationException::withMessages([
                    "entries.{$entryId}.place" => 'Isi urutan finis untuk atlet yang finis.',
                ]);
            }

            if ($row['status'] !== EventRaceEntry::STATUS_FINISHED) {
                continue;
            }

            $place = (int) $row['place'];
            if (isset($places[$place])) {
                throw ValidationException::withMessages([
                    "entries.{$entryId}.place" => 'Urutan finis sudah dipakai atlet lain di babak ini.',
                ]);
            }

            $places[$place] = true;
        }

        /*
         * Poin dihitung dari jumlah lane di babak, bukan dari jumlah yang
         * finis. Kalau memakai yang finis, nama yang finis pertama akan
         * mendapat jumlah poin berbeda tergantung siapa yang tidak muncul.
         */
        $fieldSize = max(1, $entries->count());
        $qualifiedQuota = $this->qualifiedQuota($heat, $setting);

        DB::transaction(function () use ($validated, $entries, $heat, $setting, $fieldSize, $qualifiedQuota): void {
            foreach ($validated['entries'] as $entryId => $row) {
                /** @var EventRaceEntry|null $entry */
                $entry = $entries->get((int) $entryId);
                if (! $entry instanceof EventRaceEntry) {
                    continue;
                }

                $finished = $row['status'] === EventRaceEntry::STATUS_FINISHED;
                $place = $finished ? (int) $row['place'] : null;

                $time = null;
                if ($finished && ($row['time'] ?? '') !== '') {
                    $time = EventRaceEntry::parseTime($row['time']);
                    if ($time === null) {
                        throw ValidationException::withMessages([
                            'entries.'.$entryId.'.time' => 'Waktu harus ditulis sebagai mm:ss.ddd, contoh 1:23.45.',
                        ]);
                    }
                }

                $entry->update([
                    'status' => $row['status'],
                    'place' => $place,
                    'time_ms' => $time,
                    'note' => $row['note'] ?? null,
                    'points' => $place === null ? 0 : ($setting->usesPoints() ? $fieldSize - $place + 1 : $place),
                    'is_qualified' => $place !== null
                        && $heat->stage !== $setting->decidingStage()
                        && $place <= $qualifiedQuota,
                ]);
            }

            $this->heats->syncHeatStatus($heat->refresh()->load('entries'));
        });

        Cache::forget(ChampionHistory::CACHE_KEY);

        return back()->with('status', 'Hasil '.$heat->label.' tersimpan.');
    }

    /** Lanjut ke tahap berikutnya pada tangga format: penyisihan, semifinal, atau final. */
    public function advance(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeManager($request, $event);

        $setting = $this->settingFor($request, $event);
        $stage = (string) $request->input('stage');

        abort_unless(in_array($stage, ['perempatfinal', 'qualification', 'semi_final', 'final'], true), 422, 'Tahap tidak dikenal.');

        $ladder = $setting->stageLadder();
        if (! in_array($stage, $ladder, true)) {
            return back()->with('status', 'Format tahap yang dipilih tidak memakai '.(EventRaceHeat::STAGES[$stage] ?? $stage).'.');
        }

        $previous = $setting->stageBefore($stage);
        $progress = $this->standings->stageProgress($event, $setting->category, $setting->race, $previous);

        if (! $progress['complete']) {
            return back()->with('status', 'Masih ada babak '.($previous ?? '').' yang belum selesai diisi.');
        }

        $result = $this->heats->advance($event, $setting, $stage);
        $stageLabel = EventRaceHeat::STAGES[$stage] ?? $stage;

        $status = $result['created'] > 0
            ? $stageLabel.' dibuat berisi '.$result['created'].' atlet.'
            : $stageLabel.' belum bisa dibuat.';

        return back()->with('status', $status)->with('warnings', $result['warnings']);
    }

    /**
     * Grup satu kategori dan mata lomba, diurutkan mengikuti tangga format
     * lalu nomor grup, lengkap dengan babak dan baris pesertanya.
     *
     * @return Collection<int, EventRaceGroup>
     */
    private function groupsFor(Event $event, EventCategoryRaceSetting $setting): Collection
    {
        $ladder = $setting->stageLadder();
        $positions = $this->schedule->positions($event);

        return $event->raceGroups()
            ->where('category', $setting->category)
            ->where('race', $setting->race)
            ->with([
                'heats' => fn ($query) => $query->orderBy('number')
                    ->with('entries.registration:id,participant_name,club_name,category'),
            ])
            ->get()
            ->reject(function (EventRaceGroup $group) use ($event, $setting): bool {
                // Penanda tahap lama tidak perlu tampil kalau tahap itu sudah
                // punya grup peserta yang sebenarnya.
                if ($group->heats->isNotEmpty() || (string) $group->gender !== '') {
                    return false;
                }

                return $event->raceGroups()
                    ->where('category', $setting->category)
                    ->where('race', $setting->race)
                    ->where('stage', $group->stage)
                    ->where('gender', '!=', '')
                    ->whereHas('heats')
                    ->exists();
            })
            ->sortBy(function (EventRaceGroup $group) use ($ladder, $positions): array {
                $position = $positions[RaceDaySchedule::key($group->category, $group->gender, $group->race)] ?? null;

                return [
                    $position ?? PHP_INT_MAX,
                    $position === null ? $group->genderSortOrder() : 0,
                    array_search($group->stage, $ladder, true) ?: count($ladder),
                    (int) $group->number,
                ];
            })
            ->values();
    }

    /**
     * Keterangan tiap tahap setelah babak awal, dipakai untuk tombol
     * "susun" pada grup yang belum punya babak.
     *
     * @return array<string, array{stage:string, label:string, seats:int, previous:?string, progress:array{total:int, done:int, complete:bool}}>
     */
    private function stageMeta(Event $event, EventCategoryRaceSetting $setting): array
    {
        $heatQuery = $this->heatQuery($event, $setting->category, $setting->race);
        $heatCount = max(1, (clone $heatQuery)->where('stage', 'heat')->count());
        $genderCount = max(1, (clone $heatQuery)->where('stage', 'heat')->distinct()->count('gender'));

        $meta = [];

        foreach (array_slice($setting->stageLadder(), 1) as $stage) {
            $meta[$stage] = [
                'stage' => $stage,
                'label' => EventRaceHeat::STAGES[$stage] ?? $stage,
                'seats' => match ($stage) {
                    // Jumlah babak awal sudah mencakup semua gender.
                    'qualification' => (int) $setting->qualify_count * $heatCount,
                    'semi_final' => (int) $setting->semi_finalists * $genderCount,
                    default => (int) $setting->finalists * $genderCount,
                },
                'previous' => $setting->stageBefore($stage),
                'progress' => $this->standings->stageProgress($event, $setting->category, $setting->race, $stage),
            ];
        }

        return $meta;
    }

    /**
     * Berapa orang yang boleh lolos dari tahap ini, dipakai sebagai tanda
     * "Lolos" pada tiap lane.
     */
    private function qualifiedQuota(EventRaceHeat $heat, EventCategoryRaceSetting $setting): int
    {
        return match ($heat->stage) {
            'heat', 'qualification' => $setting->qualify_count,
            'semi_final' => $setting->finalists,
            default => 0,
        };
    }

    private function heatQuery(Event $event, string $category, string $race)
    {
        return $event->raceHeats()
            ->where('category', $category)
            ->where('race', $race);
    }

    private function settingFor(Request $request, Event $event): EventCategoryRaceSetting
    {
        $categories = $this->categories($event);
        $category = (string) $request->input('kategori');

        abort_unless($categories !== [] && in_array($category, $categories, true), 404, 'Kategori tidak dikenal.');

        $races = $event->racesForCategory($category);
        $race = (string) $request->input('mata_lomba', $races[0] ?? '');

        abort_unless($races !== [] && in_array($race, $races, true), 404, 'Mata lomba tidak dikenal.');

        return $event->raceSettingFor($category, $race);
    }

    /**
     * @return array<int, string>
     */
    private function categories(Event $event): array
    {
        return collect($event->category_rules ?: collect($event->categories ?: [])->map(fn ($name): array => ['name' => $name])->all())
            ->pluck('name')
            ->map(fn ($name): string => trim((string) $name))
            ->filter()
            ->values()
            ->all();
    }

    private function authorizeManager(Request $request, Event $event): bool
    {
        abort_if($event->isAdvertisementOnly(), 403, 'Paket iklan tidak menyediakan hari lomba.');

        $isAdmin = $request->user()->role === 'admin';
        $canManageAsOwner = ! $isAdmin
            && $event->submitted_by === $request->user()->id
            && $event->status === 'approved';

        abort_unless($isAdmin || $canManageAsOwner, 403);

        return $isAdmin;
    }
}
