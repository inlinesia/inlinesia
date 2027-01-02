<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventFloorPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_event_owner_can_open_the_floor_plan_editor(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->actingAs($owner)
            ->get(route('react.owner.events.floor-plan.index', $event))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="event-floor-plan"', false)
            ->assertViewHas('reactEventFloorPlanProps', function (array $props) use ($event): bool {
                return $props['canEdit'] === true
                    && $props['event']['name'] === $event->name
                    && $props['event']['venue'] === $event->venue
                    && $props['routes']['dashboard'] === route('guest.dashboard');
            });
    }

    public function test_non_owner_can_view_an_approved_event_floor_plan_without_editing(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $stranger = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->actingAs($stranger)
            ->get(route('react.owner.events.floor-plan.index', $event))
            ->assertOk()
            ->assertViewHas('reactEventFloorPlanProps', function (array $props): bool {
                return $props['canEdit'] === false;
            });
    }

    public function test_non_owner_cannot_view_an_unapproved_event_floor_plan(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $stranger = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, ['status' => 'pending']);

        $this->actingAs($stranger)
            ->get(route('react.owner.events.floor-plan.index', $event))
            ->assertForbidden();
    }

    public function test_owner_cannot_open_a_floor_plan_for_an_unapproved_or_advertisement_event(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $pendingEvent = $this->createEvent($owner, ['status' => 'pending']);
        $advertisementEvent = $this->createEvent($owner, ['event_tier' => Event::TIER_ADVERTISEMENT]);

        $this->actingAs($owner)
            ->get(route('react.owner.events.floor-plan.index', $pendingEvent))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('react.owner.events.floor-plan.index', $advertisementEvent))
            ->assertForbidden();
    }

    public function test_admin_can_open_an_event_floor_plan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->actingAs($admin)
            ->get(route('react.owner.events.floor-plan.index', $event))
            ->assertOk()
            ->assertViewHas('reactEventFloorPlanProps', function (array $props): bool {
                return $props['canEdit'] === true;
            });
    }

    public function test_guest_is_redirected_to_login_before_opening_a_floor_plan(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->get(route('react.owner.events.floor-plan.index', $event))
            ->assertRedirect(route('login'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createEvent(User $owner, array $overrides = []): Event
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
            'regulations' => 'Peraturan standar.',
            'officials' => 'Juri.',
            'venue_conditions' => 'Lintasan siap.',
            'awards' => 'Medali.',
            'registration_info' => 'Daftar lewat web.',
            'fees' => 'Biaya dibayar.',
            'force_majeure' => 'Mengikuti panitia.',
            'categories' => ['Dewasa'],
            'category_rules' => [['name' => 'Dewasa Putra', 'genders' => ['male'], 'races' => ['Classic Slalom']]],
            'races' => ['Classic Slalom'],
            'schedule' => ['Hari pertama — pembukaan'],
            'status' => 'approved',
            'registration_open' => true,
            ...$overrides,
        ]);
    }
}
