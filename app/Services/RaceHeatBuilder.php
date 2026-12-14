<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use App\Models\EventRaceEntry;
use App\Models\EventRaceGroup;
use App\Models\EventRaceHeat;
use App\Models\EventRegistration;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Penyusun urutan lomba.
 *
 * Susunannya berlapis: tahap (grup awal → penyisihan → semifinal → final),
 * lalu grup di dalam tiap tahap, lalu babak (race) di dalam tiap grup.
 * Grup adalah satuan yang disiapkan panitia pada hari lomba dan yang
 * dilihat peserta sebelum hari lomba.
 */
class RaceHeatBuilder
{
    /**
     * Peserta yang layak masuk babak heats: sudah diterima panitia, sudah
     * membayar (kecuali event gratis), dan masuk kategori sekaligus mata
     * lomba yang diminta.
     *
     * @return Collection<int, EventRegistration>
     */
    public function entrantsFor(Event $event, string $category, string $race): Collection
    {
        return $event->registrations()
            ->where('category', $category)
            ->whereJsonContains('races', $race)
            ->where('status', 'approved')
            // Pendaftaran yang belum lunas tidak masuk babak, kecuali
            // eventnya gratis sehingga tidak ada kewajiban bayar sama sekali.
            ->when(! $event->is_free, fn ($query) => $query->where('payment_status', 'paid'))
            ->where(function ($query): void {
                $query->whereNull('cancellation_status')
                    ->orWhere('cancellation_status', '!=', 'approved');
            })
            ->orderByRaw("COALESCE(NULLIF(TRIM(club_name), ''), 'zzz')")
            ->orderBy('participant_name')
            ->get();
    }

    /**
     * Susun urutan lomba seluruh tahap untuk satu kategori dan mata lomba.
     *
     * Tahap pertama langsung diisi nama peserta. Tahap berikutnya dibuat
     * sebagai grup kosong sebagai penanda rencana, isinya baru diisi setelah
     * hasil tahap sebelumnya diketahui.
     *
     * Aturan lawan:
     * - same_club: setiap babak diisi satu klub saja, jadi klub yang sama
     *   tidak saling bertanding di babak awal.
     * - mixed: klub sebanyak mungkin tersebar merata, tanpa syarat lain.
     * - cross_club: seperti mixed, tetapi setiap babak harus punya minimal
     *   dua klub; kalau tidak bisa dipenuhi, dikembalikan apa adanya
     *   beserta catatan untuk panitia.
     *
     * @return array{created:int, heats:int, groups:int, warnings:string[]}
     */
    public function buildHeats(Event $event, EventCategoryRaceSetting $setting): array
    {
        $entrants = $this->entrantsFor($event, $setting->category, $setting->race);

        if ($entrants->isEmpty()) {
            return ['created' => 0, 'heats' => 0, 'groups' => 0, 'warnings' => ['Belum ada peserta yang diterima pada kategori dan mata lomba ini.']];
        }

        // KU campuran memang boleh mempertemukan putra dan putri. KU lain
        // disusun per gender supaya atlet putra dan putri tidak satu babak.
        $cohorts = $this->genderCohorts($entrants, $event->categoryAllowsMixedGender($setting->category));

        return DB::transaction(function () use ($event, $setting, $cohorts): array {
            if ($this->heatsQuery($event, $setting)->with('entries')->get()->contains(fn (EventRaceHeat $heat): bool => $heat->hasResults())) {
                return ['created' => 0, 'heats' => 0, 'groups' => 0, 'warnings' => ['Ada hasil yang sudah tersimpan. Reset susunan dulu sebelum menyusun ulang.']];
            }

            $this->resetArrangement($event, $setting);

            $warnings = [];
            $created = 0;
            $heatNumber = 0;
            $groupNumber = 0;

            foreach ($cohorts as $gender => $rows) {
                $entrantCount = $rows->count();
                $perHeat = max(1, $setting->effectiveRunnersPerHeat($entrantCount));
                $perGroup = max($perHeat, $setting->effectiveAthletesPerGroup($entrantCount));

                $cohortWarnings = [];
                $batches = $setting->opponent_scope === 'same_club'
                    ? $this->byClub($rows, $cohortWarnings, $perHeat)
                    : $this->balanced($rows, $perHeat, $setting->opponent_scope === 'cross_club', $cohortWarnings);

                $genderLabel = EventRaceGroup::genderLabelFor($gender);
                foreach ($cohortWarnings as $warning) {
                    $warnings[] = count($cohorts) > 1 ? '['.$genderLabel.'] '.$warning : $warning;
                }

                $localHeatNumber = 0;
                $localGroupNumber = 0;

                foreach ($this->chunkRacesIntoGroups($batches, $perGroup) as $heatBatch) {
                    $group = EventRaceGroup::create([
                        'event_id' => $event->id,
                        'category' => $setting->category,
                        'race' => $setting->race,
                        'gender' => $gender,
                        'stage' => 'heat',
                        'number' => ++$localGroupNumber,
                    ]);

                    foreach ($heatBatch as $heatRows) {
                        $heat = EventRaceHeat::create([
                            'event_id' => $event->id,
                            'event_race_group_id' => $group->id,
                            'category' => $setting->category,
                            'race' => $setting->race,
                            'gender' => $gender,
                            'stage' => 'heat',
                            'number' => ++$localHeatNumber,
                            'label' => 'Babak '.$localHeatNumber,
                            'status' => 'draft',
                            'lanes_count' => count($heatRows),
                        ]);

                        foreach (array_values($heatRows) as $index => $registration) {
                            EventRaceEntry::create([
                                'event_race_heat_id' => $heat->id,
                                'event_id' => $event->id,
                                'event_registration_id' => $registration->id,
                                'category' => $setting->category,
                                'race' => $setting->race,
                                'gender' => $this->normalizeGender($registration->gender),
                                'lane' => $index + 1,
                                'status' => EventRaceEntry::STATUS_PENDING,
                            ]);
                            $created++;
                        }
                    }
                }

                $heatNumber += $localHeatNumber;
                $groupNumber += $localGroupNumber;
            }

            // Tahap berikutnya belum bisa diisi nama karena belum tahu siapa
            // yang lolos. Satu grup penanda per tahap dipakai bersama semua
            // gender; grup peserta yang sebenarnya dibuat saat tahap disusun.
            foreach (array_slice($setting->stageLadder(), 1) as $stage) {
                EventRaceGroup::create([
                    'event_id' => $event->id,
                    'category' => $setting->category,
                    'race' => $setting->race,
                    'gender' => '',
                    'stage' => $stage,
                    'number' => 1,
                ]);
            }

            return ['created' => $created, 'heats' => $heatNumber, 'groups' => $groupNumber, 'warnings' => $warnings];
        });
    }

    /**
     * Hapus seluruh susunan (grup, babak, dan baris peserta) satu kategori
     * sekaligus mata lomba beserta hasilnya.
     */
    public function resetArrangement(Event $event, EventCategoryRaceSetting $setting): void
    {
        $heatIds = $this->heatsQuery($event, $setting)->pluck('id');

        EventRaceEntry::whereIn('event_race_heat_id', $heatIds)->delete();
        EventRaceHeat::whereIn('id', $heatIds)->delete();
        $this->groupsQuery($event, $setting)->delete();
    }

    public function hasResults(Event $event, EventCategoryRaceSetting $setting): bool
    {
        return $this->heatsQuery($event, $setting)->with('entries')->get()
            ->contains(fn (EventRaceHeat $heat): bool => $heat->hasResults());
    }

    /**
     * Bentuk babak berikutnya pada tangga format: babak penyisihan,
     * semifinal, atau final.
     *
     * Peserta yang lolos diambil dari entry berstatus finished pada tahap
     * sebelumnya, diurutkan memakai aturan penilaian kategori. Kalau kurang
     * dari dua orang, tahap tidak dibuat.
     *
     * @return array{created:int, heats:int, warnings:string[]}
     */
    public function advance(Event $event, EventCategoryRaceSetting $setting, string $targetStage): array
    {
        $previousStage = $setting->stageBefore($targetStage);

        if ($previousStage === null) {
            return ['created' => 0, 'heats' => 0, 'warnings' => ['Format tahap yang dipilih tidak punya babak sebelum '.$targetStage.'.']];
        }

        $genders = $this->gendersForStage($event, $setting, $previousStage);

        if ($genders === []) {
            return ['created' => 0, 'heats' => 0, 'warnings' => ['Belum ada peserta yang finis untuk menyusun tahap berikutnya.']];
        }

        $created = 0;
        $heats = 0;
        $warnings = [];

        foreach ($genders as $gender) {
            $result = $this->advanceCohort($event, $setting, $targetStage, $previousStage, $gender);
            $created += $result['created'];
            $heats += $result['heats'];

            $genderLabel = EventRaceGroup::genderLabelFor($gender);
            foreach ($result['warnings'] as $warning) {
                $warnings[] = count($genders) > 1 ? '['.$genderLabel.'] '.$warning : $warning;
            }
        }

        return ['created' => $created, 'heats' => $heats, 'warnings' => $warnings];
    }

    /**
     * Susun satu tahap untuk satu gender saja. Dengan begitu putra dan putri
     * punya tangga babak sendiri walaupun berada pada KU dan mata lomba yang
     * sama; KU campuran tetap memakai satu kelompok gabungan.
     *
     * @return array{created:int, heats:int, warnings:string[]}
     */
    private function advanceCohort(
        Event $event,
        EventCategoryRaceSetting $setting,
        string $targetStage,
        string $previousStage,
        string $gender,
    ): array {
        $finishers = $this->finishers($event, $setting->category, $setting->race, $previousStage, $gender);

        if (count($finishers) < 2) {
            return ['created' => 0, 'heats' => 0, 'warnings' => ['Belum cukup peserta yang finis untuk menyusun tahap berikutnya.']];
        }

        $fieldSize = $this->fieldSizeFor($event, $setting, $targetStage, $gender);

        if ($fieldSize < 2) {
            return ['created' => 0, 'heats' => 0, 'warnings' => ['Jumlah peserta untuk tahap ini minimal dua orang. Atur jumlahnya di pengaturan perlombaan.']];
        }

        $qualified = array_slice(array_values($finishers), 0, $fieldSize);
        $stageKey = match ($targetStage) {
            'perempatfinal' => 'perempatfinal',
            'semi_final' => 'semifinal',
            'final' => 'final',
            default => 'penyisihan',
        };
        // Orang per heat babak ini hanya dipakai bila panitia menyetelnya
        // di pengaturan bagan. Bila belum disetel, seluruh peserta lolos
        // menjadi satu heat secara default (misalnya 15 peserta -> 3 heat
        // @5, lolos 3 per heat -> 9 peserta dalam 1 heat perempat final).
        $perHeat = max(1, $setting->bracketStagePerHeat($stageKey) ?? count($qualified));

        if ($setting->opponent_scope === 'same_club') {
            // Satu klub per babak: pecah berdasarkan klub supaya tidak ada
            // dua orang dari klub yang sama berada di satu babak.
            $byClub = [];
            foreach ($qualified as $registration) {
                $byClub[$this->clubKey($registration)][] = $registration;
            }
            $groups = array_values(array_map(fn ($rows) => array_slice($rows, 0, $perHeat), array_values($byClub)));
        } else {
            $groups = array_chunk($qualified, max(1, min($perHeat, $fieldSize)));
        }

        $created = 0;
        $number = 0;

        DB::transaction(function () use ($event, $setting, $targetStage, $gender, $groups, &$created, &$number): void {
            $this->heatsQueryForGender($event, $setting, $gender)
                ->where('stage', $targetStage)
                ->delete();

            // Grup penanda awal tidak punya gender. Saat tahap ini disusun
            // untuk gender tertentu, penanda itu tidak dipakai lagi supaya
            // halaman hari lomba tidak menampilkan tombol susun ganda.
            if ($gender !== '') {
                $this->groupsQueryForGender($event, $setting, '')
                    ->where('stage', $targetStage)
                    ->whereDoesntHave('heats')
                    ->delete();
            }

            // Grup penanda untuk tahap ini sudah dibuat saat urutan lomba
            // disusun tanpa gender; grup peserta yang sebenarnya dibuat per
            // gender di sini.
            $group = $this->groupsQueryForGender($event, $setting, $gender)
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

            $stageLabel = EventRaceHeat::STAGES[$targetStage] ?? ucfirst($targetStage);

            foreach ($groups as $rows) {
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
                    'lanes_count' => count($rows),
                ]);

                foreach (array_values($rows) as $index => $registration) {
                    EventRaceEntry::create([
                        'event_race_heat_id' => $heat->id,
                        'event_id' => $event->id,
                        'event_registration_id' => $registration->id,
                        'category' => $setting->category,
                        'race' => $setting->race,
                        'gender' => $this->normalizeGender($registration->gender),
                        'lane' => $index + 1,
                        'status' => EventRaceEntry::STATUS_PENDING,
                    ]);
                    $created++;
                }
            }
        });

        return ['created' => $created, 'heats' => $number, 'warnings' => []];
    }

    /**
     * Tunda satu atlet: dia keluar dari gilirannya dan dipindahkan ke slot
     * paling akhir, sementara seluruh atlet di belakangnya maju satu per satu
     * sampai slot yang kosong tadi tertutup.
     *
     * Antreannya hanya sebatas satu kategori dan satu mata lomba, jadi tidak
     * pernah melewati kategori atau mata lomba lain. Karena urutan sudah
     * diputar, atlet yang didorong ke belakang selalu mendarat di grup
     * paling akhir yang masih punya antrean.
     *
     * @return array{moved:bool, message:string}
     */
    public function postpone(Event $event, EventRaceEntry $entry): array
    {
        $heat = $entry->heat;

        if (! $heat instanceof EventRaceHeat) {
            return ['moved' => false, 'message' => 'Atlet ini tidak terikat pada babak mana pun.'];
        }

        return DB::transaction(function () use ($event, $entry, $heat): array {
            $queue = $event->raceEntries()
                ->where('category', $entry->category)
                ->where('race', $entry->race)
                ->whereIn('status', [EventRaceEntry::STATUS_PENDING, EventRaceEntry::STATUS_POSTPONED])
                ->whereHas('heat', fn ($query) => $query->where('stage', $heat->stage)->where('gender', $heat->gender))
                ->with(['heat:id,event_race_group_id,stage,number', 'heat.group:id,number'])
                ->get()
                ->sortBy(fn (EventRaceEntry $row): array => [
                    (int) ($row->heat?->group?->number ?? 0),
                    (int) ($row->heat?->number ?? 0),
                    (int) ($row->lane ?? 0),
                ])
                ->values();

            $index = $queue->search(fn (EventRaceEntry $row): bool => $row->id === $entry->id);

            if ($index === false) {
                return ['moved' => false, 'message' => 'Atlet ini sudah memperoleh keputusan sehingga tidak bisa didunda.'];
            }

            $slots = $queue->map(fn (EventRaceEntry $row): array => [
                'heat_id' => $row->event_race_heat_id,
                'lane' => (int) $row->lane,
            ])->all();

            // Sisipkan kembali atlet yang didunda di posisi paling akhir;
            // seluruh atlet sesudah dia bergeser satu slot ke depan.
            $order = $queue->values();
            $order->splice((int) $index, 1);
            $order->push($entry);

            $touched = [];
            $moves = [];

            // Kunci unik (babak, lane) membuat perpindahan tidak boleh
            // menabrak slot yang masih ditempati. Semua atlet yang berpindah
            // diparkir dulu ke lane cadangan, baru setelah itu menempati
            // lane barunya masing-masing.
            foreach ($order as $position => $row) {
                $slot = $slots[$position];
                $originalHeatId = $row->event_race_heat_id;
                $changed = $originalHeatId !== $slot['heat_id'] || (int) $row->lane !== $slot['lane'];

                $touched[$originalHeatId] = true;
                $touched[$slot['heat_id']] = true;

                if (! $changed) {
                    continue;
                }

                $moves[] = ['row' => $row, 'lane' => $slot['lane']];
                $row->event_race_heat_id = $slot['heat_id'];
                $row->lane = 1000 + $position;
                $row->save();
            }

            foreach ($moves as $move) {
                $move['row']->lane = $move['lane'];
                $move['row']->save();
            }

            $entry->status = EventRaceEntry::STATUS_POSTPONED;
            $entry->place = null;
            $entry->time_ms = null;
            $entry->points = 0;
            $entry->is_qualified = false;
            $entry->note = $entry->note ?: 'Ditunda panitia';
            $entry->save();

            foreach (array_keys($touched) as $heatId) {
                $this->syncHeatStatus(EventRaceHeat::find($heatId));
            }

            return [
                'moved' => true,
                'message' => 'Atlet dipindahkan ke urutan paling akhir; atlet lain di antrean maju satu per satu.',
            ];
        });
    }

    /**
     * Perbarui status babak dari sisa lane yang belum menghasilkan keputusan.
     * Lane berstatus ditunda masih dihitung belum selesai karena atletnya
     * tetap harus balapan.
     */
    public function syncHeatStatus(?EventRaceHeat $heat): void
    {
        if (! $heat instanceof EventRaceHeat) {
            return;
        }

        $entries = $heat->entries;
        if ($entries->isEmpty()) {
            return;
        }

        $awaiting = $entries->filter(fn (EventRaceEntry $entry): bool => $entry->isAwaitingRace())->count();
        $decided = $entries->count() - $awaiting;

        $heat->update([
            'status' => $awaiting === 0 ? 'done' : ($decided > 0 ? 'running' : 'draft'),
            'finished_at' => $awaiting === 0 ? ($heat->finished_at ?? now()) : null,
            'started_at' => $heat->started_at ?? ($decided > 0 ? now() : null),
        ]);
    }

    /**
     * Pecah daftar babak menjadi batch berukuran satu grup. Satu grup
     * berisi beberapa babak berurutan sehingga menjadi satu blok jadwal
     * yang disiapkan panitia sekaligus.
     *
     * @param  array<int, array<int, EventRegistration>>  $races
     * @return array<int, array<int, array<int, EventRegistration>>>
     */
    private function chunkRacesIntoGroups(array $races, int $perGroup): array
    {
        $groups = [];
        $batch = [];
        $size = 0;

        foreach ($races as $rows) {
            $batch[] = $rows;
            $size += count($rows);

            if ($size >= $perGroup) {
                $groups[] = $batch;
                $batch = [];
                $size = 0;
            }
        }

        if ($batch !== []) {
            $groups[] = $batch;
        }

        return $groups;
    }

    /**
     * Kelompokkan peserta per gender. KU campuran memakai satu kelompok
     * kosong supaya putra dan putri tetap boleh berada di babak yang sama.
     *
     * @param  Collection<int, EventRegistration>  $entrants
     * @return array<string, Collection<int, EventRegistration>>
     */
    private function genderCohorts(Collection $entrants, bool $mixed): array
    {
        if ($mixed) {
            return ['' => $entrants->values()];
        }

        $cohorts = [];

        foreach ($entrants as $registration) {
            $gender = $this->normalizeGender($registration->gender);
            $cohorts[$gender] ??= collect();
            $cohorts[$gender]->push($registration);
        }

        uksort($cohorts, fn (string $a, string $b): int => $this->genderSortOrder($a) <=> $this->genderSortOrder($b));

        return $cohorts;
    }

    /**
     * Gender yang sudah punya babak pada tahap sebelumnya. KU campuran
     * selalu dianggap satu kelompok agar perilaku lamanya tidak berubah.
     *
     * @return array<int, string>
     */
    private function gendersForStage(Event $event, EventCategoryRaceSetting $setting, string $stage): array
    {
        if ($event->categoryAllowsMixedGender($setting->category)) {
            return [''];
        }

        $genders = $this->heatsQuery($event, $setting)
            ->where('stage', $stage)
            ->distinct()
            ->pluck('gender')
            ->map(fn ($gender): string => (string) $gender)
            ->unique()
            ->values()
            ->all();

        usort($genders, fn (string $a, string $b): int => $this->genderSortOrder($a) <=> $this->genderSortOrder($b));

        return $genders;
    }

    private function normalizeGender(mixed $gender): string
    {
        return in_array($gender, ['male', 'female'], true) ? (string) $gender : 'unknown';
    }

    private function genderSortOrder(string $gender): int
    {
        return match ($gender) {
            '' => 0,
            'male' => 1,
            'female' => 2,
            default => 3,
        };
    }

    /**
     * Berapa orang yang diangkut ke satu tahap.
     *
     * Babak penyisihan menampung seluruh yang lolos dari babak grup, sedangkan
     * semifinal dan final dibatasi jumlah kursinya masing-masing. Hitungannya
     * per gender supaya putra dan putri tidak berebut kursi yang sama.
     */
    private function fieldSizeFor(Event $event, EventCategoryRaceSetting $setting, string $targetStage, string $gender): int
    {
        return match ($targetStage) {
            'qualification' => (int) $setting->qualify_count
                * max(1, $this->stageHeatCount($event, $setting, 'heat', $gender)),
            'perempatfinal' => (int) ($setting->bracketConfig()['penyisihan']['advance'] ?? $setting->qualify_count)
                * max(1, $this->stageHeatCount($event, $setting, 'heat', $gender)),
            'semi_final' => (int) $setting->semi_finalists,
            default => (int) $setting->finalists,
        };
    }

    private function stageHeatCount(Event $event, EventCategoryRaceSetting $setting, string $stage, string $gender): int
    {
        return $this->heatsQueryForGender($event, $setting, $gender)
            ->where('stage', $stage)
            ->count();
    }

    private function heatsQuery(Event $event, EventCategoryRaceSetting $setting): HasMany
    {
        return $event->raceHeats()
            ->where('category', $setting->category)
            ->where('race', $setting->race);
    }

    private function heatsQueryForGender(Event $event, EventCategoryRaceSetting $setting, string $gender): HasMany
    {
        return $this->heatsQuery($event, $setting)->where('gender', $gender);
    }

    private function groupsQuery(Event $event, EventCategoryRaceSetting $setting): HasMany
    {
        return $event->raceGroups()
            ->where('category', $setting->category)
            ->where('race', $setting->race);
    }

    private function groupsQueryForGender(Event $event, EventCategoryRaceSetting $setting, string $gender): HasMany
    {
        return $this->groupsQuery($event, $setting)->where('gender', $gender);
    }

    /**
     * Semua entry yang finis pada satu tahap, diurutkan oleh aturan penilaian
     * kategori: untuk mode poin, jumlah poin turun; untuk mode kualifikasi,
     * jumlah poin posisi naik. Bila gender diisi, hanya babak gender itu yang
     * diambil supaya peserta putra tidak lolos ke final putri.
     *
     * @return array<int, EventRegistration>
     */
    public function finishers(Event $event, string $category, string $race, string $stage, ?string $gender = null): array
    {
        $entries = $event->raceEntries()->where('category', $category)
            ->where('race', $race)
            ->where('status', EventRaceEntry::STATUS_FINISHED)
            ->whereHas('heat', function ($query) use ($stage, $gender): void {
                $query->where('stage', $stage);

                if ($gender !== null) {
                    $query->where('gender', $gender);
                }
            })
            ->whereHas('registration', function ($query): void {
                $query->whereNull('cancellation_status')
                    ->orWhere('cancellation_status', '!=', 'approved');
            })
            ->get();

        $setting = $event->raceSettingFor($category, $race);

        // Sistem timer memakai catatan waktu tercepat per heat; sistem poin
        // memakai akumulasi poin; sistem gugur memakai jumlah poin posisi.
        $system = (string) $setting->scoring_system;

        return $entries
            ->sortBy([
                match ($system) {
                    'timer' => fn (EventRaceEntry $a, EventRaceEntry $b): int => ($a->time_ms ?? PHP_INT_MAX) <=> ($b->time_ms ?? PHP_INT_MAX),
                    'points' => fn (EventRaceEntry $a, EventRaceEntry $b): int => $b->points <=> $a->points,
                    default => fn (EventRaceEntry $a, EventRaceEntry $b): int => $a->points <=> $b->points,
                },
                fn (EventRaceEntry $a, EventRaceEntry $b): int => ($a->place ?? 99) <=> ($b->place ?? 99),
                fn (EventRaceEntry $a, EventRaceEntry $b): int => ($a->time_ms ?? PHP_INT_MAX) <=> ($b->time_ms ?? PHP_INT_MAX),
            ])
            ->map(fn (EventRaceEntry $entry): EventRegistration => $entry->registration)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Pecah peserta menurut klub. Club dengan peserta terbanyak diletakkan
     * lebih dulu supaya pembagian slotnya konsisten.
     *
     * @param  Collection<int, EventRegistration>  $entrants
     * @return array<int, array<int, EventRegistration>>
     */
    private function byClub(Collection $entrants, array &$warnings, int $perHeat): array
    {
        $groups = [];

        foreach ($entrants->groupBy(fn (EventRegistration $r): string => $this->clubKey($r))->all() as $club => $rows) {
            $chunks = array_chunk($rows->values()->all(), $perHeat);
            foreach ($chunks as $chunk) {
                $groups[] = $chunk;
            }

            if (count($rows) > $perHeat * 4) {
                $warnings[] = 'Klub '.$club.' punya '.count($rows).' atlet sehingga butuh '.count($chunks).' babak.';
            }
        }

        return $groups;
    }

    /**
     * Susun babak dengan mengisi ulang: atlet berikutnya selalu masuk babak
     * yang paling sedikit memuat klubnya, lalu babak yang paling kosong.
     * Hasilnya klub tersebar merata dan, untuk cross_club, tiap babak cenderung
     * sudah lintas klub sejak awal.
     *
     * @param  Collection<int, EventRegistration>  $entrants
     * @return array<int, array<int, EventRegistration>>
     */
    private function balanced(Collection $entrants, int $perHeat, bool $requireCrossClub, array &$warnings): array
    {
        $total = $entrants->count();
        $heatCount = max(1, (int) ceil($total / $perHeat));

        // Klub dengan peserta terbanyak didahulukan agar tidak jadi penumpuk di babak terakhir.
        $ordered = $entrants
            ->groupBy(fn (EventRegistration $r): string => $this->clubKey($r))
            ->sortByDesc(fn ($rows) => $rows->count())
            ->flatMap(fn ($rows) => $rows->sortBy('participant_name')->values()->all())
            ->values()
            ->all();

        /** @var array<int, array<int, EventRegistration>> $heats */
        $heats = array_fill(0, $heatCount, []);

        foreach ($ordered as $registration) {
            $club = $this->clubKey($registration);

            $best = null;
            foreach ($heats as $index => $heat) {
                $sameClub = count(array_filter($heat, fn (EventRegistration $row): bool => $this->clubKey($row) === $club));

                $score = [$sameClub, count($heat), $index];
                if ($best === null || $score < $best[0]) {
                    $best = [$score, $index];
                }
            }

            $heats[$best[1]][] = $registration;
        }

        $heats = array_values(array_filter($heats, fn (array $heat): bool => $heat !== []));

        if ($requireCrossClub) {
            foreach ($heats as $index => $heat) {
                $clubs = array_unique(array_map(fn (EventRegistration $r): string => $this->clubKey($r), $heat));
                if (count($clubs) < 2 && count($heats) > 1) {
                    $warnings[] = 'Babak '.($index + 1).' hanya berisi satu klub ('.reset($clubs).') sehingga aturan lintas klub tidak bisa dipenuhi.';
                }
            }
        }

        return $heats;
    }

    private function clubKey(EventRegistration $registration): string
    {
        $club = trim((string) $registration->club_name);

        return $club === '' ? 'Tanpa klub' : $club;
    }
}
