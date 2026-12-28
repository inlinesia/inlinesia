<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRaceGroup;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\RaceHeatBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactRaceDayTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_race_day_renders_groups_heats_and_standings(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 6);
        $this->buildHeats($event);

        $this->actingAs($owner)
            ->get(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk()
            ->assertSee('/react/dasbor-peserta/kejuaraan/'.$event->id.'/perlombaan/hari', false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($owner)
            ->get(route('react.owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="event-race-day"', false)
            ->assertViewHas('reactEventRaceDayProps', function (array $props) use ($event): bool {
                $group = $props['groups'][0] ?? null;
                $heat = $group['heats'][0] ?? null;
                $entry = $heat['entries'][0] ?? null;

                return $props['event']['id'] === $event->id
                    && $props['category'] === 'Junior'
                    && $props['race'] === 'Classic Slalom'
                    && $props['routes']['bladeDay'] === route('owner.events.race.day', $event)
                    && $props['entryStatuses'] !== []
                    && $group !== null
                    && $group['isPrepared'] === false
                    && $group['prepareUrl'] === route('owner.events.race.group.prepare', [$event, EventRaceGroup::query()->firstOrFail()])
                    && $heat !== null
                    && $heat['editable'] === false
                    && $entry !== null
                    && $entry['name'] !== ''
                    && $entry['postponeUrl'] !== null;
            });
    }

    public function test_react_race_day_exposes_editable_heats_after_group_is_prepared(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 6);
        $this->buildHeats($event);

        $group = EventRaceGroup::query()->firstOrFail();

        $this->actingAs($owner)
            ->post(route('owner.events.race.group.prepare', [$event, $group]))
            ->assertRedirect();

        $this->actingAs($owner)
            ->get(route('react.owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk()
            ->assertViewHas('reactEventRaceDayProps', function (array $props): bool {
                $group = $props['groups'][0] ?? null;

                return $group['isPrepared'] === true
                    && $group['heats'][0]['editable'] === true
                    && $group['heats'][0]['updateUrl'] !== null;
            });
    }

    public function test_react_race_day_requires_ownership(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $stranger = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 6);
        $this->buildHeats($event);

        $this->actingAs($stranger)
            ->get(route('react.owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertForbidden();
    }

    private function createEvent(User $owner): Event
    {
        $startDate = today()->addMonth();

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => 'Kediri Roller Cup',
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Padepokan PSHT',
            'venue_address' => 'Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'categories' => ['Junior'],
            'category_rules' => [['name' => 'Junior', 'races' => ['Classic Slalom']]],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => 'approved',
        ]);
    }

    private function saveFormat(Event $event): void
    {
        $event->raceSettings()->create([
            'category' => 'Junior',
            'race' => 'Classic Slalom',
            'runners_per_heat' => 3,
            'athletes_per_group' => 6,
            'scoring_system' => 'qualification',
            'qualify_count' => 3,
            'stages' => 'direct_final',
            'semi_finalists' => 0,
            'finalists' => 8,
            'champion_count' => 3,
            'opponent_scope' => 'mixed',
            'grouping_mode' => 'manual',
        ]);
    }

    private function makeEntrants(Event $event, int $count): void
    {
        foreach (range(1, $count) as $index) {
            EventRegistration::create([
                'event_id' => $event->id,
                'user_id' => User::factory()->create(['role' => 'individual'])->id,
                'participant_name' => sprintf('Atlet Junior %02d', $index),
                'gender' => 'male',
                'birth_year' => 2012,
                'club_name' => 'Klub Inline Demo',
                'category' => 'Junior',
                'races' => ['Classic Slalom'],
                'fee_total' => 150000,
                'status' => 'approved',
                'payment_status' => 'paid',
            ]);
        }
    }

    private function buildHeats(Event $event): void
    {
        app(RaceHeatBuilder::class)
            ->buildHeats($event, $event->raceSettingFor('Junior', 'Classic Slalom'));
    }
}
