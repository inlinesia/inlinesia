<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventRaceBracketController extends Controller
{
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

        $groups = $event->raceGroups()
            ->where('category', $category)
            ->where('race', $race)
            ->where('stage', 'heat')
            ->with(['heats.entries.registration' => fn ($q) => $q->orderBy('lane')])
            ->get()
            ->sortBy('number')
            ->values();

        $stages = $this->stages($setting);

        return view('verified.events.race.bracket', [
            'isAdmin' => $isAdmin,
            'event' => $event,
            'categories' => $categories,
            'races' => $races,
            'category' => $category,
            'race' => $race,
            'setting' => $setting,
            'groups' => $groups,
            'stages' => $stages,
        ]);
    }

    /** Urutan tahap bagan: penyisihan, perempat final, semifinal, final, juara. */
    private function stages(EventCategoryRaceSetting $setting): array
    {
        $stages = [
            [
                'key' => 'penyisihan',
                'label' => 'Penyisihan',
                'subtitle' => 'Babak awal · semua atlet',
            ],
        ];

        if ($setting->hasSemiFinal()) {
            $stages[] = [
                'key' => 'perempat-final',
                'label' => 'Perempat Final',
                'subtitle' => 'Perempat final',
            ];
            $stages[] = [
                'key' => 'semifinal',
                'label' => 'Semifinal',
                'subtitle' => $setting->semi_finalists.' kursi',
            ];
        } elseif ($setting->hasFinal()) {
            $stages[] = [
                'key' => 'perempat-final',
                'label' => 'Perempat Final',
                'subtitle' => 'Tidak dipakai',
            ];
            $stages[] = [
                'key' => 'semifinal',
                'label' => 'Semifinal',
                'subtitle' => 'Tidak dipakai',
            ];
        }

        if ($setting->hasFinal()) {
            $stages[] = [
                'key' => 'final',
                'label' => 'Final',
                'subtitle' => $setting->finalists.' kursi',
            ];
        } else {
            $stages[] = [
                'key' => 'final',
                'label' => 'Final',
                'subtitle' => 'Tidak dipakai',
            ];
        }

        $stages[] = [
            'key' => 'juara',
            'label' => 'Juara',
            'subtitle' => $setting->champion_count.' juara teratas',
        ];

        return $stages;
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
