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
        $event->update(['google_maps_link' => 'https://maps.app.goo.gl/KediriVenue']);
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
                    && collect($props['events'])->firstWhere('id', $event->id)['googleMapsLink'] === 'https://maps.app.goo.gl/KediriVenue'
                    && $props['registrationView']['available'] === true;
            });
    }

    public function test_react_dashboard_props_keep_owner_actions_and_links_for_owned_events(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner, 'approved', [
            'registration_open' => true,
            'google_maps_link' => 'https://maps.app.goo.gl/KediriVenue',
        ]);

        $this->actingAs($owner)
            ->get(route('react.guest.dashboard'))
            ->assertOk()
            ->assertViewHas('reactGuestDashboardProps', function (array $props) use ($event): bool {
                $owned = collect($props['ownedEvents'])->firstWhere('id', $event->id);

                return $owned !== null
                    && $owned['canToggleRegistration'] === true
                    && $owned['canTransferOwnership'] === false
                    && $owned['transferUrl'] === null
                    && $owned['toggleUrl'] === route('event-applications.toggle-registration', $event)
                    && $owned['canManageCategories'] === true
                    && $owned['canManageFinance'] === true
                    && $owned['canEditFloorPlan'] === true
                    && $owned['floorPlanUrl'] === route('react.owner.events.floor-plan.index', $event)
                    && $owned['googleMapsLink'] === 'https://maps.app.goo.gl/KediriVenue'
                    && $owned['filesUrl'] === route('react.events.files.index', $event)
                    && $owned['editUrl'] === route('event-applications.edit', $event)
                    && $owned['deleteUrl'] === route('event-applications.destroy', $event)
                    && $props['transferableEventOwners'] === [];
            });
    }

    public function test_react_dashboard_exposes_transfer_choices_only_for_admin_owned_events_to_admins(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $verifiedOwner = User::factory()->create(['role' => 'club_manager', 'name' => 'Pemilik Terverifikasi']);
        $unverifiedOwner = User::factory()->unverified()->create(['role' => 'individual']);
        $regularOwner = User::factory()->create(['role' => 'organizer']);
        $adminOwnedEvent = $this->createEvent($admin, 'approved', ['name' => 'Event Admin']);
        $unassignedEvent = $this->createEvent($admin, 'approved', ['name' => 'Event Belum Bertuan']);
        $unassignedEvent->update(['submitted_by' => null]);
        $regularOwnedEvent = $this->createEvent($regularOwner, 'approved', ['name' => 'Event Organizer']);

        $this->actingAs($admin)
            ->get(route('react.guest.dashboard'))
            ->assertSee($verifiedOwner->email)
            ->assertDontSee($unverifiedOwner->email)
            ->assertViewHas('reactGuestDashboardProps', function (array $props) use ($admin, $adminOwnedEvent, $unassignedEvent, $regularOwnedEvent, $verifiedOwner): bool {
                $events = collect($props['ownedEvents'])->keyBy('id');
                $transferableOwners = collect($props['transferableEventOwners']);

                return $events[$adminOwnedEvent->id]['canTransferOwnership'] === true
                    && $events[$adminOwnedEvent->id]['transferUrl'] === route('admin.events.ownership.react-update', $adminOwnedEvent)
                    && $events[$unassignedEvent->id]['canTransferOwnership'] === true
                    && $events[$unassignedEvent->id]['transferUrl'] === route('admin.events.ownership.react-update', $unassignedEvent)
                    && $events[$regularOwnedEvent->id]['canTransferOwnership'] === false
                    && $events[$regularOwnedEvent->id]['transferUrl'] === null
                    && $transferableOwners->contains('id', $verifiedOwner->id)
                    && $transferableOwners->doesntContain('id', $admin->id);
            });
    }

    public function test_admin_can_transfer_event_from_react_dashboard_and_returns_to_react(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $newOwner = User::factory()->create(['role' => 'club_manager', 'name' => 'Pengelola Baru']);
        $event = $this->createEvent($admin, 'approved', ['name' => 'Event React']);

        $this->actingAs($admin)
            ->patch(route('admin.events.ownership.react-update', $event), [
                'owner_id' => $newOwner->id,
            ])
            ->assertRedirect(route('react.guest.dashboard'))
            ->assertSessionHas('status', "Kepemilikan event “{$event->name}” dialihkan kepada {$newOwner->name}.");

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'submitted_by' => $newOwner->id,
            'status' => 'approved',
        ]);
    }

    public function test_non_admin_cannot_transfer_event_from_react_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($admin, 'approved');

        $this->actingAs($owner)
            ->patch(route('admin.events.ownership.react-update', $event), [
                'owner_id' => $owner->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'submitted_by' => $admin->id,
        ]);
    }

    public function test_invalid_transfer_from_react_dashboard_returns_errors_without_invalid_old_input_shape(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'approved');

        $this->followingRedirects()
            ->actingAs($admin)
            ->from(route('react.guest.dashboard'))
            ->patch(route('admin.events.ownership.react-update', $event), [
                'owner_id' => ['invalid'],
            ])
            ->assertOk()
            ->assertViewHas('reactGuestDashboardProps', function (array $props): bool {
                $this->assertSame('', $props['oldInput']['owner_id']);
                $this->assertArrayHasKey('owner_id', $props['errors']);
                $this->assertNotEmpty($props['validationErrors']);

                return true;
            });

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'submitted_by' => $admin->id,
        ]);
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
