<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use App\Models\EventRaceHeat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Satu halaman fokus untuk mengatur grup dan babak pada satu baris
 * KU + gender + mata lomba. Angka yang tersimpan ditampilkan sebagai denah
 * tahapan sekaligus form yang bisa diperbarui tanpa meninggalkan halaman.
 */
class EventRaceSchemeController extends Controller
{
    public function show(Request $request, Event $event): View
    {
        $isAdmin = $this->authorizeManager($request, $event);
        $categories = $this->categories($event);
        abort_if($categories === [], 404, 'Belum ada kategori yang bisa diatur.');

        $category = $this->selectedCategory($request, $categories);
        $races = $event->racesForCategory($category);
        abort_if($races === [], 404, 'Kategori ini belum punya mata lomba.');

        $race = $this->selectedRace($request, $races);
        $gender = $this->selectedGender($request);
        $setting = $event->raceSettingFor($category, $race);
        $entrantQuery = $this->entrantQuery($event, $category, $race, $gender);
        $entrantCount = $entrantQuery->count();
        $participantNames = (clone $entrantQuery)
            ->get(['participant_name'])
            ->map(fn ($registration): string => trim((string) $registration->participant_name))
            ->filter()
            ->values()
            ->all();
        usort($participantNames, fn (string $a, string $b): int => strnatcasecmp($a, $b));

        return view('verified.events.race.scheme', [
            'isAdmin' => $isAdmin,
            'event' => $event,
            'categories' => $categories,
            'category' => $category,
            'races' => $races,
            'race' => $race,
            'gender' => $gender,
            'genderLabel' => $this->genderLabel($gender),
            'setting' => $setting,
            'entrantCount' => $entrantCount,
            'participantNames' => $participantNames,
            'scheme' => $this->scheme($setting, $entrantCount),
            'hideSidebar' => true,
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeManager($request, $event);

        $categories = $this->categories($event);
        abort_if($categories === [], 404, 'Belum ada kategori yang bisa diatur.');

        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in($categories)],
            'race' => ['required', 'string', 'max:120'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'grouping_mode' => ['required', Rule::in(array_keys(EventCategoryRaceSetting::GROUPING_MODES))],
            'athletes_per_group' => ['required', 'integer', 'min:1', 'max:500'],
            'runners_per_heat' => ['required', 'integer', 'min:2', 'max:24'],
            'qualify_count' => ['required', 'integer', 'min:1', 'max:24'],
            'scoring_system' => ['required', Rule::in(array_keys(EventCategoryRaceSetting::SCORING_SYSTEMS))],
            'stages' => ['required', Rule::in(array_keys(EventCategoryRaceSetting::STAGES))],
            'semi_finalists' => ['nullable', 'integer', 'min:0', 'max:48'],
            'finalists' => ['required', 'integer', 'min:2', 'max:48'],
            'champion_count' => ['required', 'integer', 'min:1', 'max:12'],
            'opponent_scope' => ['required', Rule::in(array_keys(EventCategoryRaceSetting::OPPONENT_SCOPES))],
        ]);

        $races = $event->racesForCategory($validated['category']);
        if (! in_array($validated['race'], $races, true)) {
            throw ValidationException::withMessages([
                'race' => 'Mata lomba ini tidak dipertandingkan pada kategori tersebut.',
            ]);
        }

        if ((int) $validated['qualify_count'] > (int) $validated['runners_per_heat']) {
            throw ValidationException::withMessages([
                'qualify_count' => 'Jumlah yang lolos tidak boleh lebih banyak dari jumlah orang per babak.',
            ]);
        }

        if ((int) $validated['champion_count'] > (int) $validated['finalists']) {
            throw ValidationException::withMessages([
                'champion_count' => 'Jumlah juara tidak boleh lebih banyak dari jumlah peserta final.',
            ]);
        }

        if ((int) $validated['athletes_per_group'] < (int) $validated['runners_per_heat']) {
            throw ValidationException::withMessages([
                'athletes_per_group' => 'Atlet per grup tidak boleh lebih sedikit dari orang per babak.',
            ]);
        }

        $usesSemiFinal = in_array($validated['stages'], ['perempatfinal', 'semi_final', 'qualification_round'], true);
        if ($usesSemiFinal && (int) ($validated['semi_finalists'] ?? 0) < 2) {
            throw ValidationException::withMessages([
                'semi_finalists' => 'Peserta semifinal minimal dua orang.',
            ]);
        }

        $setting = $event->raceSettings()->firstOrNew([
            'category' => $validated['category'],
            'race' => $validated['race'],
        ]);

        $setting->fill([
            'grouping_mode' => $validated['grouping_mode'],
            'athletes_per_group' => (int) $validated['athletes_per_group'],
            'runners_per_heat' => (int) $validated['runners_per_heat'],
            'qualify_count' => (int) $validated['qualify_count'],
            'scoring_system' => $validated['scoring_system'],
            'stages' => $validated['stages'],
            'semi_finalists' => $usesSemiFinal ? (int) $validated['semi_finalists'] : 0,
            'finalists' => (int) $validated['finalists'],
            'champion_count' => (int) $validated['champion_count'],
            'opponent_scope' => $validated['opponent_scope'],
            // Susunan lama tidak otomatis cocok dengan aturan baru.
            'released_at' => null,
        ])->save();

        return redirect()
            ->route('owner.events.race.scheme', [
                'event' => $event,
                'kategori' => $validated['category'],
                'mata_lomba' => $validated['race'],
                'gender' => $validated['gender'] ?? '',
            ])
            ->with('status', 'Pengaturan grup dan babak tersimpan.');
    }

    /**
     * Angka ringkas yang dipakai denah dan kartu ringkasan.
     *
     * @return array{
     *     per_heat: int,
     *     per_group: int,
     *     heat_count: int,
     *     group_count: int,
     *     stages: array<int, array{key: string, label: string, seats: int, boxes: int, prefix: string, detail: string}>
     * }
     */
    private function scheme(EventCategoryRaceSetting $setting, int $entrantCount): array
    {
        $entrants = max(0, $entrantCount);
        $sample = max(1, $entrants);
        $perHeat = max(1, $setting->effectiveRunnersPerHeat($sample));
        $perGroup = max($perHeat, $setting->effectiveAthletesPerGroup($sample));
        $heatCount = $entrants > 0 ? (int) ceil($entrants / $perHeat) : 0;
        $groupCount = $entrants > 0 ? (int) ceil($entrants / $perGroup) : 0;

        $stages = [];

        foreach ($setting->stageLadder() as $stage) {
            $label = EventRaceHeat::STAGES[$stage] ?? ucfirst($stage);
            $seats = 0;
            $boxes = 1;
            $prefix = $label;
            $detail = '';

            switch ($stage) {
                case 'heat':
                    $seats = $entrants;
                    $boxes = $groupCount;
                    $prefix = 'Grup';
                    $detail = $entrants > 0
                        ? $entrants.' peserta · '.$perHeat.' per babak · '.$perGroup.' per grup'
                        : 'Belum ada peserta yang masuk pada baris ini.';
                    break;
                case 'qualification':
                    $seats = (int) $setting->qualify_count * max(1, $heatCount);
                    $prefix = 'Penyisihan';
                    $detail = $setting->qualify_count.' orang lolos per babak · ±'.$seats.' kursi dari '.$heatCount.' babak';
                    break;
                case 'perempatfinal':
                    $seats = (int) $setting->finalists;
                    $prefix = 'Perempatfinal';
                    $detail = $seats.' kursi perempat final dari hasil penyisihan.';
                    break;
                case 'semi_final':
                    $seats = (int) $setting->semi_finalists;
                    $prefix = 'Semifinal';
                    $detail = $seats.' kursi semifinal dari hasil babak sebelumnya.';
                    break;
                case 'final':
                    $seats = (int) $setting->finalists;
                    $prefix = 'Final';
                    $detail = $seats.' kursi final untuk memperebutkan juara.';
                    break;
            }

            $stages[] = [
                'key' => $stage,
                'label' => $label,
                'seats' => $seats,
                'boxes' => $boxes,
                'prefix' => $prefix,
                'detail' => $detail,
            ];
        }

        $stages[] = [
            'key' => 'champion',
            'label' => 'Juara',
            'seats' => (int) $setting->champion_count,
            'boxes' => 1,
            'prefix' => 'Juara',
            'detail' => 'Peringkat 1 sampai '.$setting->champion_count.' diumumkan sebagai juara.',
        ];

        return [
            'per_heat' => $perHeat,
            'per_group' => $perGroup,
            'heat_count' => $heatCount,
            'group_count' => $groupCount,
            'stages' => $stages,
        ];
    }

    private function entrantQuery(Event $event, string $category, string $race, string $gender): Builder
    {
        return $event->registrations()
            ->getQuery()
            ->where('category', $category)
            ->whereJsonContains('races', $race)
            ->where('status', 'approved')
            ->when(! $event->is_free, fn (Builder $query) => $query->where('payment_status', 'paid'))
            ->when($gender !== '', fn (Builder $query) => $query->where('gender', $gender));
    }

    /**
     * @return array<int, string>
     */
    private function categories(Event $event): array
    {
        $rules = $event->category_rules ?: collect($event->categories ?: [])
            ->map(fn (string $name): array => ['name' => $name])
            ->all();

        return collect($rules)
            ->pluck('name')
            ->map(fn ($name): string => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $categories
     */
    private function selectedCategory(Request $request, array $categories): string
    {
        $category = $request->query('kategori');

        return is_string($category) && in_array($category, $categories, true)
            ? $category
            : $categories[0];
    }

    /**
     * @param  array<int, string>  $races
     */
    private function selectedRace(Request $request, array $races): string
    {
        $race = $request->query('mata_lomba');

        return is_string($race) && in_array($race, $races, true)
            ? $race
            : $races[0];
    }

    private function selectedGender(Request $request): string
    {
        $gender = $request->query('gender');

        return is_string($gender) && in_array($gender, ['male', 'female'], true) ? $gender : '';
    }

    private function genderLabel(string $gender): string
    {
        return match ($gender) {
            'male' => 'Putra',
            'female' => 'Putri',
            default => 'Campuran',
        };
    }

    /**
     * Admin boleh membuka semua event; pemilik hanya event miliknya.
     */
    private function authorizeManager(Request $request, Event $event): bool
    {
        abort_if($event->isAdvertisementOnly(), 403, 'Paket iklan tidak menyediakan pengaturan perlombaan.');

        $user = $request->user();
        abort_unless($user !== null && $event->isManagedBy($user), 403);

        return $user->isAdmin();
    }
}
