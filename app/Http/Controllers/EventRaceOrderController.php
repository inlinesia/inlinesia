<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use App\Models\EventRaceGroup;
use App\Models\Sponsor;
use App\Services\RaceDaySchedule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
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
        [$schedule, $sections] = $this->buildSections($event, $raceDaySchedule);

        return view('verified.events.race.order', [
            'event' => $event,
            'sections' => $sections,
            'schedule' => $schedule,
        ]);
    }

    public function reactShow(Event $event, RaceDaySchedule $raceDaySchedule): View
    {
        [$schedule, $sections] = $this->buildSections($event, $raceDaySchedule);

        return view('react.race-order', [
            'reactRaceOrderProps' => [
                'event' => [
                    'id' => $event->id,
                    'name' => $event->name,
                    'dateRange' => $event->start_date->format('d/m/Y').'–'.$event->end_date->format('d/m/Y'),
                    'venue' => $event->venue,
                ],
                'schedule' => $schedule,
                'sections' => $sections->map(function (array $section): array {
                    $setting = $section['setting'];
                    $groups = $section['groups'];

                    return [
                        'category' => $section['category'],
                        'race' => $section['race'],
                        'running' => $section['running'],
                        'stageLabel' => $setting->stageLabel(),
                        'groupCount' => $groups->count(),
                        'heatCount' => $groups->sum(fn (EventRaceGroup $group) => $group->heats->count()),
                        'athleteCount' => $groups->sum(fn (EventRaceGroup $group) => $group->heats->sum(fn ($heat) => $heat->entries->count())),
                        'groups' => $groups->map(function (EventRaceGroup $group): array {
                            $status = $group->status();

                            return [
                                'id' => $group->id,
                                'label' => $group->label(),
                                'stageLabel' => $group->stageLabel(),
                                'status' => $status,
                                'statusLabel' => $group->statusLabel(),
                                'running' => $status === EventRaceGroup::RUNNING,
                                'athleteCount' => $group->heats->sum(fn ($heat) => $heat->entries->count()),
                                'heats' => $group->heats->map(fn ($heat): array => [
                                    'id' => $heat->id,
                                    'label' => $heat->label ?? $group->stageLabel().' '.$heat->number,
                                    'entries' => $heat->entries->sortBy('lane')->values()->map(fn ($entry): array => [
                                        'id' => $entry->id,
                                        'lane' => $entry->lane,
                                        'bib' => $entry->registration?->bib_number ?: '—',
                                        'name' => $entry->registration?->participant_name ?? 'Peserta tidak ditemukan',
                                        'club' => trim((string) ($entry->registration?->club_name)) ?: 'Tanpa klub',
                                    ])->all(),
                                ])->values()->all(),
                            ];
                        })->values()->all(),
                    ];
                })->values()->all(),
                'statusMessage' => session('status'),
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
                    'name' => $event->submitter?->name,
                    'role' => null,
                    'isAdmin' => false,
                    'hasVerifiedEmail' => true,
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
                ],
            ],
        ]);
    }

    /**
     * Menyusun jadwal dan bagian urutan lomba yang sudah dirilis.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: Collection<int, array<string, mixed>>}
     */
    private function buildSections(Event $event, RaceDaySchedule $raceDaySchedule): array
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

        return [$schedule, $sections];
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
