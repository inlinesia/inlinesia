<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactEventListingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_event_listing_links_to_react_and_react_shows_only_approved_upcoming_events(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'approved', 'Kejuaraan React Terbuka');
        $event->update([
            'category_rules' => [['name' => 'Junior']],
            'whatsapp_group_link' => 'https://chat.whatsapp.com/ABC123',
            'google_maps_link' => 'https://maps.app.goo.gl/KediriVenue',
        ]);
        $this->createEvent($owner, 'pending', 'Kejuaraan React Menunggu');
        $this->createEvent($owner, 'approved', 'Kejuaraan React Lampau', -4);

        $this->get(route('events.index'))
            ->assertSee(route('react.events.index'), false)
            ->assertSeeText('Buka versi React');

        $this->get(route('react.events.index'))
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="events"', false)
            ->assertSeeText('Kejuaraan React Terbuka')
            ->assertSeeText('Masuk untuk mendaftar')
            ->assertDontSeeText('Kejuaraan React Menunggu')
            ->assertDontSeeText('Kejuaraan React Lampau')
            ->assertViewHas('reactEventsProps', function (array $props) use ($event): bool {
                $listedEvent = collect($props['events'])->firstWhere('id', $event->id);

                return $listedEvent !== null
                    && $listedEvent['registrationAction']['label'] === 'Masuk untuk mendaftar'
                    && $listedEvent['whatsappGroupLink'] === 'https://chat.whatsapp.com/ABC123'
                    && $listedEvent['googleMapsLink'] === 'https://maps.app.goo.gl/KediriVenue';
            });
    }

    public function test_guest_sees_a_link_only_for_a_saved_public_floor_plan(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $savedEvent = $this->createEvent($owner, 'approved', 'Kejuaraan Dengan Denah');
        $savedEvent->update(['floor_plan' => ['lines' => [], 'objects' => [], 'notes' => [], 'scale' => 0.1]]);
        $unsavedEvent = $this->createEvent($owner, 'approved', 'Kejuaraan Tanpa Denah');

        $this->get(route('react.events.index'))
            ->assertViewHas('reactEventsProps', function (array $props) use ($savedEvent, $unsavedEvent): bool {
                $saved = collect($props['events'])->firstWhere('id', $savedEvent->id);
                $unsaved = collect($props['events'])->firstWhere('id', $unsavedEvent->id);

                return $saved['floorPlanUrl'] === route('react.events.floor-plan.show', $savedEvent)
                    && $unsaved['floorPlanUrl'] === null;
            });
    }

    public function test_verified_event_owner_can_open_the_roster_from_the_react_listing(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner, 'approved', 'Kejuaraan React Milik Pengelola');

        $this->actingAs($owner)
            ->get(route('react.events.index'))
            ->assertSeeText('Lihat semua atlet')
            ->assertViewHas('reactEventsProps', function (array $props) use ($event): bool {
                $listedEvent = collect($props['events'])->firstWhere('id', $event->id);

                return $listedEvent !== null
                    && $listedEvent['rosterAction']['label'] === 'Lihat semua atlet'
                    && $listedEvent['rosterAction']['url'] === route('events.registrations.index', $event);
            });
    }

    public function test_verified_users_see_floor_plan_and_file_links_when_registration_is_closed(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $viewer = User::factory()->create(['role' => 'individual']);
        $event = $this->createEvent($owner, 'approved', 'Kejuaraan Tanpa Pendaftaran');
        $event->update([
            'registration_open' => false,
            'floor_plan' => ['lines' => [], 'objects' => [], 'notes' => [], 'scale' => 0.1],
        ]);

        $this->actingAs($viewer)
            ->get(route('react.events.index'))
            ->assertViewHas('reactEventsProps', function (array $props) use ($event): bool {
                $listedEvent = collect($props['events'])->firstWhere('id', $event->id);

                return $listedEvent !== null
                    && $listedEvent['registrationIsOpen'] === false
                    && $listedEvent['floorPlanUrl'] === route('react.events.floor-plan.show', $event)
                    && $listedEvent['canEditFloorPlan'] === false
                    && $listedEvent['filesUrl'] === route('react.events.files.index', $event);
            });
    }

    public function test_unverified_account_still_sees_the_floor_plan_link_on_the_react_listing(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $viewer = User::factory()->unverified()->create(['role' => 'individual']);
        $event = $this->createEvent($owner, 'approved', 'Kejuaraan Tanpa Verifikasi');
        $event->update(['floor_plan' => ['lines' => [], 'objects' => [], 'notes' => [], 'scale' => 0.1]]);

        $this->actingAs($viewer)
            ->get(route('react.events.index'))
            ->assertViewHas('reactEventsProps', function (array $props) use ($event): bool {
                $listedEvent = collect($props['events'])->firstWhere('id', $event->id);

                return $listedEvent !== null
                    && $listedEvent['floorPlanUrl'] === route('react.events.floor-plan.show', $event)
                    && $listedEvent['canEditFloorPlan'] === false;
            });
    }

    public function test_react_listing_pagination_stays_on_the_react_route(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        for ($index = 1; $index <= 16; $index++) {
            $this->createEvent($owner, 'approved', "Kejuaraan React {$index}", 30 + $index);
        }

        $this->get(route('react.events.index'))
            ->assertViewHas('reactEventsProps', function (array $props): bool {
                return $props['pagination']['nextUrl'] === route('react.events.index', ['page' => 2]);
            });

        $this->get(route('react.events.index', ['page' => 2]))
            ->assertViewHas('reactEventsProps', function (array $props): bool {
                return $props['pagination']['previousUrl'] === route('react.events.index', ['page' => 1])
                    && collect($props['events'])->pluck('name')->all() === ['Kejuaraan React 16'];
            });
    }

    private function createEvent(User $owner, string $status, string $name, int $daysFromToday = 30): Event
    {
        $startDate = today()->addDays($daysFromToday);

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => $name,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kediri',
            'scale' => 'Kota',
            'categories' => ['Junior'],
            'category_rules' => [],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => $status,
            'registration_open' => $status === 'approved',
        ]);
    }
}
