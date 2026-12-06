<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use App\Models\EventRaceGroup;
use App\Services\RaceDaySchedule;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman urutan lomba: susunan grup dan babak yang sudah dirilis panitia,
 * bisa dibuka seluruh peserta dan klub setelah masuk akun.
 *
 * Halaman ini hanya menampilkan urutan (siapa lawan siapa di babak mana)
 * beserta status grupnya — menunggu, sedang berlangsung, atau selesai.
 * Keputusan hasil lomba tetap ada di halaman hari lomba.
 */
class EventRaceOrderController extends Controller
{
    public function show(Event $event, RaceDaySchedule $raceDaySchedule): View
    {
        $schedule = $raceDaySchedule->entries($event);
        $positions = [];
        $sectionPositions = [];

        foreach ($schedule as $position => $entry) {
            $positions[$entry['key']] = $position;
            $sectionKey = $entry['category']."\x1f".$entry['race'];
            $sectionPositions[$sectionKey] ??= $position;
        }

        $released = $event->raceSettings()
            ->whereNotNull('released_at')
            ->get()
            ->sortBy(fn (EventCategoryRaceSetting $setting): array => [
                $sectionPositions[$setting->category."\x1f".$setting->race] ?? PHP_INT_MAX,
                $setting->category,
                $setting->race,
            ])
            ->values();

        $groups = $event->raceGroups()
            ->with([
                'heats' => fn ($query) => $query->orderBy('number')
                    ->with('entries.registration:id,participant_name,club_name'),
            ])
            ->get()
            ->groupBy(fn (EventRaceGroup $group): string => $group->category.'|'.$group->race);

        $sections = $released
            ->map(function (EventCategoryRaceSetting $setting) use ($groups, $positions): ?array {
                $rows = $this->arrangedGroups(
                    $groups->get($setting->category.'|'.$setting->race, collect()),
                    $setting,
                    $positions,
                )->filter(fn (EventRaceGroup $group): bool => $group->heats->isNotEmpty());

                if ($rows->isEmpty()) {
                    return null;
                }

                return [
                    'setting' => $setting,
                    'category' => $setting->category,
                    'race' => $setting->race,
                    'groups' => $rows,
                    'running' => $rows->contains(fn (EventRaceGroup $group): bool => $group->status() === EventRaceGroup::RUNNING),
                ];
            })
            ->filter()
            ->values();

        return view('verified.events.race.order', [
            'event' => $event,
            'sections' => $sections,
            'schedule' => $schedule,
        ]);
    }

    /**
     * @param  Collection<int, EventRaceGroup>  $groups
     * @param  array<string, int>  $positions
     * @return Collection<int, EventRaceGroup>
     */
    private function arrangedGroups(Collection $groups, EventCategoryRaceSetting $setting, array $positions): Collection
    {
        $ladder = $setting->stageLadder();

        return $groups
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
}
