<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\RaceHeatBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactRaceBracketTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_the_react_bracket_and_release_it(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 6);
        $this->buildHeats($event);

        $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertSee('/react/dasbor-peserta/kejuaraan/'.$event->id.'/perlombaan/bagan', false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($owner)
            ->get(route('react.owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="event-race-bracket"', false)
            ->assertViewHas('reactEventRaceBracketProps', function (array $props) use ($event): bool {
                $column = collect($props['columns'])->firstWhere('key', 'penyisihan');

                return $props['event']['id'] === $event->id
                    && $props['category'] === 'Junior'
                    && $props['race'] === 'Classic Slalom'
                    && $props['canManage'] === true
                    && $props['released'] === false
                    && $props['routes']['bladeBracket'] === route('owner.events.race.bracket', $event)
                    && $props['stageSettings'] !== []
                    && $props['podium'] !== []
                    && $props['hasBracketData'] === true
                    && $column !== null
                    && $column['label'] === 'Penyisihan'
                    && $column['heats'] !== [];
            });
    }

    public function test_participant_cannot_open_unreleased_bracket_but_can_after_release(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $viewer = User::factory()->create(['role' => 'individual']);

        $this->saveFormat($event);
        $this->makeEntrants($event, 6);
        $this->buildHeats($event);

        $this->actingAs($viewer)
            ->get(route('react.owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior']))
            ->assertForbidden();

        $setting = $event->raceSettings()->where('category', 'Junior')->sole();
        $setting->update(['bracket_released_at' => now()]);

        $this->actingAs($viewer)
            ->get(route('react.owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk()
            ->assertViewHas('reactEventRaceBracketProps', function (array $props): bool {
                return $props['canManage'] === false
                    && $props['released'] === true;
            });
    }

    public function test_react_bracket_requires_a_category_and_race(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $event->update(['category_rules' => [], 'categories' => []]);

        $this->actingAs($owner)
            ->get(route('react.owner.events.race.bracket', ['event' => $event]))
            ->assertNotFound();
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
