<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventRaceSchemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_the_scheme_and_settings_for_one_ku_gender_and_race(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $event->raceSettings()->create($this->settingAttributes([
            'runners_per_heat' => 5,
            'athletes_per_group' => 20,
            'qualify_count' => 2,
            'stages' => 'semi_final',
            'semi_finalists' => 4,
            'finalists' => 8,
            'champion_count' => 3,
        ]));
        $this->makeEntrant($event, 'male');
        $this->makeEntrant($event, 'male');

        $this->actingAs($owner)
            ->get(route('owner.events.race.scheme', [
                'event' => $event,
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'gender' => 'male',
            ]))
            ->assertOk()
            ->assertViewIs('verified.events.race.scheme')
            ->assertSeeText('Atur Grup & Babak')
            ->assertSee('bagan')
            ->assertSee('Peserta per babak')
            ->assertSee('Semifinal')
            ->assertSee('Final')
            ->assertSee('Juara')
            ->assertSee('Putra')
            ->assertSee('Grup 1')
            ->assertSee('Atlet Skema')
            ->assertSee('Semifinal 4')
            ->assertSee('Final 8')
            ->assertSee('Juara 3');
    }

    public function test_owner_can_save_group_and_stage_settings_from_the_scheme_page(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->actingAs($owner)
            ->put(route('owner.events.race.scheme.update', $event), $this->payload())
            ->assertRedirect(route('owner.events.race.scheme', [
                'event' => $event,
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'gender' => 'male',
            ]))
            ->assertSessionHas('status', 'Pengaturan grup dan babak tersimpan.');

        $this->assertDatabaseHas('event_category_race_settings', [
            'event_id' => $event->id,
            'category' => 'Junior',
            'race' => 'Classic Slalom',
            'runners_per_heat' => 5,
            'athletes_per_group' => 20,
            'qualify_count' => 2,
            'stages' => 'semi_final',
            'semi_finalists' => 4,
            'finalists' => 8,
            'champion_count' => 3,
        ]);
    }

    public function test_scheme_rejects_more_qualifiers_than_runners_in_a_heat(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->actingAs($owner)
            ->put(route('owner.events.race.scheme.update', $event), $this->payload([
                'runners_per_heat' => 5,
                'qualify_count' => 6,
            ]))
            ->assertSessionHasErrors('qualify_count');

        $this->assertDatabaseCount('event_category_race_settings', 0);
    }

    public function test_scheme_page_is_for_the_owner_and_admin_only(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $route = route('owner.events.race.scheme', [
            'event' => $event,
            'kategori' => 'Junior',
            'mata_lomba' => 'Classic Slalom',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'individual']))
            ->get($route)
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get($route)
            ->assertOk();
    }

    private function createEvent(User $owner): Event
    {
        $startDate = today()->addMonth();

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => 'Kejuaraan Skema',
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Skema',
            'venue_address' => 'Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'categories' => ['Junior'],
            'category_rules' => [[
                'name' => 'Junior',
                'races' => ['Classic Slalom'],
                'genders' => ['male', 'female'],
            ]],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => 'approved',
            'registration_open' => true,
        ]);
    }

    public function test_direct_final_bagan_renders_penyisihan_groups_and_final_slots(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $event->raceSettings()->create($this->settingAttributes([
            'runners_per_heat' => 5,
            'athletes_per_group' => 15,
            'qualify_count' => 2,
            'stages' => 'direct_final',
            'finalists' => 6,
            'champion_count' => 3,
        ]));

        for ($i = 1; $i <= 15; $i++) {
            $registration = $this->makeEntrant($event, 'male');
            $registration->update(['participant_name' => (string) $i]);
        }

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.scheme', [
                'event' => $event,
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'gender' => 'male',
            ]))
            ->assertOk()
            ->assertSee('bagan')
            ->assertSee('Penyisihan')
            ->assertSee('Final')
            ->assertSee('Grup 1')
            ->assertSee('Grup 2')
            ->assertSee('Grup 3')
            ->assertSee('15 peserta · 3 grup · 5 per grup')
            ->assertSee('6 kotak · 2 lolos per grup')
            ->assertSee('3 juara teratas')
            ->assertSee('Final 6')
            ->assertDontSee('Final 7');

        foreach (range(1, 15) as $participant) {
            $response->assertSee((string) $participant);
        }
    }

    private function makeEntrant(Event $event, string $gender): EventRegistration
    {
        return EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => User::factory()->create()->id,
            'participant_name' => 'Atlet Skema',
            'birth_year' => 2012,
            'gender' => $gender,
            'club_name' => 'Klub Skema',
            'category' => 'Junior',
            'races' => ['Classic Slalom'],
            'fee_total' => 150000,
            'status' => 'approved',
            'payment_status' => 'paid',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function settingAttributes(array $overrides = []): array
    {
        return array_merge([
            'category' => 'Junior',
            'race' => 'Classic Slalom',
            'runners_per_heat' => 6,
            'athletes_per_group' => 15,
            'qualify_count' => 3,
            'scoring_system' => 'qualification',
            'stages' => 'direct_final',
            'semi_finalists' => 0,
            'finalists' => 8,
            'champion_count' => 3,
            'opponent_scope' => 'mixed',
            'grouping_mode' => 'manual',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category' => 'Junior',
            'race' => 'Classic Slalom',
            'gender' => 'male',
            'grouping_mode' => 'manual',
            'athletes_per_group' => 20,
            'runners_per_heat' => 5,
            'qualify_count' => 2,
            'scoring_system' => 'qualification',
            'stages' => 'semi_final',
            'semi_finalists' => 4,
            'finalists' => 8,
            'champion_count' => 3,
            'opponent_scope' => 'mixed',
        ], $overrides);
    }
}
