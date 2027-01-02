<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactGuestDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_dashboard_requires_login_and_renders_own_data_only(): void
    {
        $this->get(route('react.guest.dashboard'))->assertRedirect(route('login'));

        $user = User::factory()->create(['role' => 'individual', 'name' => 'Pemilik Dasbor']);
        $other = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($user, 'approved');
        $this->createRegistration($event, $user, 'Atlet Milik Saya');
        $this->createRegistration($event, $other, 'Atlet Milik Orang Lain');

        $this->actingAs($user)
            ->get(route('guest.dashboard'))
            ->assertOk()
            ->assertSee(route('react.guest.dashboard'), false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($user)
            ->get(route('react.guest.dashboard'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="guest-dashboard"', false)
            ->assertViewHas('reactGuestDashboardProps', function (array $props) use ($event): bool {
                $names = collect($props['registrations'])->pluck('participantName')->all();
                $registration = $props['registrations'][0] ?? [];

                return $props['isAdmin'] === false
                    && $props['account']['name'] === 'Pemilik Dasbor'
                    && $props['registrations'] !== []
                    && $names === ['Atlet Milik Saya']
                    && $registration['eventName'] === 'Kediri Roller Cup'
                    && $registration['isPaid'] === false
                    && collect($props['events'])->firstWhere('id', $event->id)['name'] === 'Kediri Roller Cup'
                    && $props['registrationView']['available'] === true;
            });
    }

    public function test_react_dashboard_props_keep_owner_actions_and_links_for_owned_events(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner, 'approved', [
            'registration_open' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('react.guest.dashboard'))
            ->assertOk()
            ->assertViewHas('reactGuestDashboardProps', function (array $props) use ($event): bool {
                $owned = collect($props['ownedEvents'])->firstWhere('id', $event->id);

                return $owned !== null
                    && $owned['canToggleRegistration'] === true
                    && $owned['toggleUrl'] === route('event-applications.toggle-registration', $event)
                    && $owned['canManageCategories'] === true
                    && $owned['canManageFinance'] === true
                    && $owned['canEditFloorPlan'] === true
                    && $owned['floorPlanUrl'] === route('react.owner.events.floor-plan.index', $event)
                    && $owned['filesUrl'] === route('react.events.files.index', $event)
                    && $owned['editUrl'] === route('event-applications.edit', $event)
                    && $owned['deleteUrl'] === route('event-applications.destroy', $event);
            });
    }

    public function test_react_dashboard_shows_floor_plan_link_as_read_only_for_other_roles(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $viewer = User::factory()->create(['role' => 'individual']);
        $event = $this->createEvent($owner, 'approved');

        $this->actingAs($viewer)
            ->get(route('react.guest.dashboard'))
            ->assertOk()
            ->assertViewHas('reactGuestDashboardProps', function (array $props) use ($event): bool {
                $availableEvent = collect($props['events'])->firstWhere('id', $event->id);

                return $availableEvent !== null
                    && $availableEvent['floorPlanUrl'] === route('react.owner.events.floor-plan.index', $event)
                    && $availableEvent['filesUrl'] === route('react.events.files.index', $event)
                    && $availableEvent['canEditFloorPlan'] === false;
            });
    }

    public function test_react_dashboard_requires_verified_access_middleware(): void
    {
        $unverified = User::factory()->unverified()->create(['role' => 'individual']);

        $this->actingAs($unverified)
            ->get(route('react.guest.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_react_dashboard_shows_pending_cancellation_requests_with_contact_action(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner, 'approved');
        $registration = $this->createRegistration($event, $owner, 'Atlet Pembatalan');
        $registration->update([
            'cancellation_status' => 'pending',
            'cancellation_reason' => 'Sakit',
            'cancellation_requested_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('react.guest.dashboard'))
            ->assertOk()
            ->assertViewHas('reactGuestDashboardProps', function (array $props) use ($event, $registration): bool {
                $request = $props['cancellationRequests'][0] ?? null;

                return $request !== null
                    && $request['participantName'] === 'Atlet Pembatalan'
                    && $request['eventName'] === $event->name
                    && $request['reason'] === 'Sakit'
                    && $request['reviewUrl'] === route('events.registrations.cancellations.review', [$event, $registration])
                    && $request['contactUrl'] === route('events.registrations.cancellations.contact', [$event, $registration]);
            });
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createEvent(User $owner, string $status, array $overrides = []): Event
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
            'regulations' => 'Peraturan pertandingan standar.',
            'officials' => 'Juri dan pencatat waktu.',
            'venue_conditions' => 'Permukaan lintasan telah diperiksa.',
            'awards' => 'Medali untuk juara.',
            'categories' => ['Dewasa'],
            'category_rules' => [
                [
                    'name' => 'Dewasa Putra',
                    'birth_date_from' => '1990-01-01',
                    'birth_date_to' => '2015-12-31',
                    'genders' => ['male'],
                    'races' => ['Classic Slalom'],
                ],
            ],
            'races' => ['Classic Slalom'],
            'registration_deadline' => $startDate->copy()->subDay()->format('Y-m-d'),
            'registration_info' => 'Daftar melalui portal Inlinesia.',
            'fees' => 'Biaya dibayar kepada penyelenggara.',
            'force_majeure' => 'Panitia akan mengumumkan perubahan jadwal.',
            'schedule' => ['Hari pertama — pembukaan'],
            'status' => $status,
            'registration_open' => true,
            ...$overrides,
        ]);
    }

    private function createRegistration(Event $event, User $user, string $name): EventRegistration
    {
        return EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'participant_name' => $name,
            'nik' => '3515014402100001',
            'nik_hash' => hash_hmac('sha256', '3515014402100001', (string) config('app.key')),
            'gender' => 'male',
            'date_of_birth' => '2012-03-04',
            'birth_year' => 2012,
            'address' => 'Kediri',
            'guardian_name' => 'Wali Atlet',
            'whatsapp' => '081234567890',
            'races' => ['Classic Slalom'],
            'status' => 'pending',
        ]);
    }
}
