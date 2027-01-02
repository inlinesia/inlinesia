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
                    && $props['routes']['dashboard'] === route('guest.dashboard')
                    && $props['routes']['saveFloorPlan'] === route('owner.events.floor-plan.update', $event)
                    && $props['hasSavedFloorPlan'] === false;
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

    public function test_owner_can_save_and_update_a_floor_plan(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $floorPlan = $this->floorPlan();

        $this->actingAs($owner)
            ->putJson(route('owner.events.floor-plan.update', $event), ['floor_plan' => $floorPlan])
            ->assertOk()
            ->assertJsonPath('message', 'Denah berhasil disimpan.');

        $this->assertSame($floorPlan, $event->fresh()->floor_plan);

        $floorPlan['notes'][0]['text'] = 'Pintu masuk utama';

        $this->putJson(route('owner.events.floor-plan.update', $event), ['floor_plan' => $floorPlan])
            ->assertOk()
            ->assertJsonPath('message', 'Denah berhasil diperbarui.');

        $this->assertSame($floorPlan, $event->fresh()->floor_plan);
    }

    public function test_owner_can_save_a_floor_plan_containing_only_lines(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $floorPlan = $this->floorPlan();
        $floorPlan['objects'] = [];
        $floorPlan['notes'] = [];

        $this->actingAs($owner)
            ->putJson(route('owner.events.floor-plan.update', $event), ['floor_plan' => $floorPlan])
            ->assertOk()
            ->assertJsonPath('message', 'Denah berhasil disimpan.');

        $this->assertSame($floorPlan, $event->fresh()->floor_plan);
    }

    public function test_owner_can_save_a_floor_plan_containing_only_objects(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $floorPlan = $this->floorPlan();
        $floorPlan['lines'] = [];
        $floorPlan['notes'] = [];

        $this->actingAs($owner)
            ->putJson(route('owner.events.floor-plan.update', $event), ['floor_plan' => $floorPlan])
            ->assertOk()
            ->assertJsonPath('message', 'Denah berhasil disimpan.');

        $this->assertSame($floorPlan, $event->fresh()->floor_plan);
    }

    public function test_public_can_view_a_saved_floor_plan_for_an_approved_event(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, ['floor_plan' => $this->floorPlan()]);

        $this->get(route('react.events.floor-plan.show', $event))
            ->assertOk()
            ->assertViewHas('reactEventFloorPlanProps', function (array $props) use ($event): bool {
                return $props['canEdit'] === false
                    && $props['hasSavedFloorPlan'] === true
                    && $props['floorPlan'] === $event->floor_plan
                    && $props['routes']['back'] === route('events.index');
            });
    }

    public function test_public_cannot_view_an_unsaved_or_unapproved_floor_plan(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $unsavedEvent = $this->createEvent($owner);
        $unapprovedEvent = $this->createEvent($owner, [
            'status' => 'pending',
            'floor_plan' => $this->floorPlan(),
        ]);

        $this->get(route('react.events.floor-plan.show', $unsavedEvent))
            ->assertNotFound();

        $this->get(route('react.events.floor-plan.show', $unapprovedEvent))
            ->assertNotFound();
    }

    public function test_non_owner_cannot_save_a_floor_plan(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $stranger = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->actingAs($stranger)
            ->putJson(route('owner.events.floor-plan.update', $event), ['floor_plan' => $this->floorPlan()])
            ->assertForbidden();

        $this->assertNull($event->fresh()->floor_plan);
    }

    public function test_owner_cannot_save_an_unapproved_or_advertisement_floor_plan(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $unapprovedEvent = $this->createEvent($owner, ['status' => 'pending']);
        $advertisementEvent = $this->createEvent($owner, ['event_tier' => Event::TIER_ADVERTISEMENT]);

        $this->actingAs($owner)
            ->putJson(route('owner.events.floor-plan.update', $unapprovedEvent), ['floor_plan' => $this->floorPlan()])
            ->assertForbidden();

        $this->putJson(route('owner.events.floor-plan.update', $advertisementEvent), ['floor_plan' => $this->floorPlan()])
            ->assertForbidden();

        $this->assertNull($unapprovedEvent->fresh()->floor_plan);
        $this->assertNull($advertisementEvent->fresh()->floor_plan);
    }

    public function test_admin_can_save_a_floor_plan_for_an_unapproved_event(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, ['status' => 'pending']);
        $floorPlan = $this->floorPlan();

        $this->actingAs($admin)
            ->putJson(route('owner.events.floor-plan.update', $event), ['floor_plan' => $floorPlan])
            ->assertOk();

        $this->assertSame($floorPlan, $event->fresh()->floor_plan);
    }

    public function test_floor_plan_save_rejects_unexpected_keys_without_changing_the_event(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $floorPlan = $this->floorPlan();
        $floorPlan['is_admin'] = true;

        $this->actingAs($owner)
            ->putJson(route('owner.events.floor-plan.update', $event), ['floor_plan' => $floorPlan])
            ->assertInvalid(['floor_plan']);

        $this->assertNull($event->fresh()->floor_plan);
    }

    public function test_floor_plan_save_rejects_invalid_object_dimensions(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $floorPlan = $this->floorPlan();
        $floorPlan['objects'][0]['w'] = 0;

        $this->actingAs($owner)
            ->putJson(route('owner.events.floor-plan.update', $event), ['floor_plan' => $floorPlan])
            ->assertInvalid(['floor_plan.objects.0.w']);

        $this->assertNull($event->fresh()->floor_plan);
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

    /**
     * @return array{
     *     lines: array<int, array{a: array{x: int, y: int}, b: array{x: int, y: int}}>,
     *     objects: array<int, array{type: string, label: string, x: int, y: int, w: int, h: int, rotation: int}>,
     *     notes: array<int, array{text: string, x: int, y: int, size: int, color: string, rotation: int}>,
     *     scale: float
     * }
     */
    private function floorPlan(): array
    {
        return [
            'lines' => [
                ['a' => ['x' => 0, 'y' => 0], 'b' => ['x' => 64, 'y' => 0]],
            ],
            'objects' => [
                ['type' => 'table', 'label' => 'MEJA', 'x' => 50, 'y' => 40, 'w' => 32, 'h' => 32, 'rotation' => 0],
            ],
            'notes' => [
                ['text' => 'Pintu masuk', 'x' => 10, 'y' => 10, 'size' => 16, 'color' => '#17202b', 'rotation' => 0],
            ],
            'scale' => 0.1,
        ];
    }
}
