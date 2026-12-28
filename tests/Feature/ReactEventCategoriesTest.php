<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactEventCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_the_react_categories_summary(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);

        $this->actingAs($owner)
            ->get(route('owner.events.categories.edit', $event))
            ->assertOk()
            ->assertSee(route('react.owner.events.categories.edit', $event), false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($owner)
            ->get(route('react.owner.events.categories.edit', $event))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="event-categories"', false)
            ->assertViewHas('reactEventCategoriesProps', function (array $props) use ($event): bool {
                $rule = $props['rules'][0] ?? null;

                return $props['event']['id'] === $event->id
                    && $props['event']['isFree'] === false
                    && $props['isAdmin'] === false
                    && $props['routes']['editForm'] === route('owner.events.categories.edit', $event)
                    && $props['routes']['dashboard'] === route('guest.dashboard')
                    && $rule !== null
                    && $rule['eligibilityType'] === 'age'
                    && $rule['minimumAge'] === 10
                    && $rule['maximumAge'] === 14
                    && $rule['genders'] === ['male']
                    && $rule['races'] === ['Classic Slalom']
                    && $rule['packageFee'] === 150000
                    && $rule['requiredRaces'] === 1
                    && str_contains((string) $rule['quotaStatus'], 'peserta');
            });
    }

    public function test_react_categories_summary_is_forbidden_for_strangers(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $stranger = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);

        $this->actingAs($stranger)
            ->get(route('react.owner.events.categories.edit', $event))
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
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kota Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'categories' => ['Junior'],
            'category_rules' => [[
                'name' => 'Junior Putra',
                'eligibility_type' => 'age',
                'minimum_age' => 10,
                'maximum_age' => 14,
                'genders' => ['male'],
                'races' => ['Classic Slalom'],
                'required_races' => 1,
                'package_fee' => 150000,
            ]],
            'races' => ['Classic Slalom'],
            'regulations' => 'Peraturan standar.',
            'officials' => 'Juri.',
            'venue_conditions' => 'Lintasan siap.',
            'awards' => 'Medali.',
            'registration_info' => 'Daftar lewat web.',
            'fees' => 'Biaya dibayar.',
            'force_majeure' => 'Mengikuti panitia.',
            'schedule' => ['Hari pertama — pembukaan'],
            'status' => 'approved',
            'registration_open' => true,
        ]);
    }
}
