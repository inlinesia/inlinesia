<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRaceEntry;
use App\Models\EventRegistration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ChampionHistory
{
    public const CACHE_KEY = 'champion-history';

    public function __construct(private RaceStandings $standings) {}

    /**
     * @return Collection<int, array{event: Event, year: int, champions: Collection<int, array<string, mixed>>}>
     */
    public function all(): Collection
    {
        $cached = Cache::get(self::CACHE_KEY);
        if ($cached instanceof Collection) {
            return $cached;
        }

        if ($cached !== null) {
            Cache::forget(self::CACHE_KEY);
        }

        $history = $this->build();
        Cache::put(self::CACHE_KEY, $history, now()->addMinutes(10));

        return $history;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return Collection<int, array{event: Event, year: int, champions: Collection<int, array<string, mixed>>}>
     */
    private function build(): Collection
    {
        $events = Event::query()
            ->where('status', 'approved')
            ->whereHas('raceEntries', fn ($query) => $query->where('status', EventRaceEntry::STATUS_FINISHED))
            ->with('raceSettings')
            ->orderByDesc('start_date')
            ->get();

        $history = collect();

        foreach ($events as $event) {
            $champions = collect();

            foreach ($event->raceSettings as $setting) {
                foreach ($this->standings->forCategory($event, $setting) as $row) {
                    if (! $row['is_champion']) {
                        continue;
                    }

                    /** @var EventRegistration|null $registration */
                    $registration = $row['registration'];
                    if ($registration === null) {
                        continue;
                    }

                    $times = collect($row['entries'])
                        ->filter(fn (EventRaceEntry $entry): bool => $entry->status === EventRaceEntry::STATUS_FINISHED && $entry->time_ms !== null)
                        ->pluck('time_ms')
                        ->sort()
                        ->values();

                    $champions->push([
                        'category' => $setting->category,
                        'race' => $setting->race,
                        'rank' => $row['rank'],
                        'bib' => $registration->bib_number,
                        'name' => $row['name'],
                        'club' => $row['club'],
                        'score' => $row['score'],
                        'time_ms' => $times->first(),
                    ]);
                }
            }

            if ($champions->isNotEmpty()) {
                $history->push([
                    'event' => $event,
                    'year' => $event->start_date->year,
                    'champions' => $champions->sortBy('rank')->values(),
                ]);
            }
        }

        return $history;
    }
}
