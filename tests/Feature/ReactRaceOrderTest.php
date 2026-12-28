<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRaceGroup;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\RaceHeatBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactRaceOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_race_order_requires_login(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->get(route('react.events.race.order', $event))->assertRedirect(route('login'));
    }

    public function test_react_race_order_renders_released_schedule(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $participant = User::factory()->create();
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 6);
        $this->buildHeats($event);

        $this->actingAs($participant)
            ->get(route('events.race.order', $event))
            ->assertOk()
            ->assertSee(route('react.events.race.order', $event), false)
            ->assertSeeText('Buka versi React');

        // Belum dirilis: tidak ada bagian urutan.
        $this->actingAs($participant)
            ->get(route('react.events.race.order', $event))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="race-order"', false)
            ->assertViewHas('reactRaceOrderProps', fn (array $props): bool => $props['sections'] === []);

        $setting = $event->raceSettings()->where('category', 'Junior')->sole();
        $setting->update(['released_at' => now()]);

        $group = EventRaceGroup::query()->where('category', 'Junior')->firstOrFail();
        $group->update(['started_at' => now()]);

        $this->actingAs($participant)
            ->get(route('react.events.race.order', $event))
            ->assertOk()
            ->assertViewHas('reactRaceOrderProps', function (array $props) use ($event): bool {
                $section = $props['sections'][0] ?? null;
                $group = $section['groups'][0] ?? null;
                $entry = $group['heats'][0]['entries'][0] ?? null;

                return $props['event']['id'] === $event->id
                    && $props['routes']['dashboard'] === route('guest.dashboard')
                    && $section !== null
                    && $section['category'] === 'Junior'
                    && $section['race'] === 'Classic Slalom'
                    && $section['heatCount'] > 0
                    && $section['groupCount'] > 0
                    && $group['label'] !== ''
                    && $entry !== null
                    && $entry['name'] !== ''
                    && $entry['lane'] !== null;
            });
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
