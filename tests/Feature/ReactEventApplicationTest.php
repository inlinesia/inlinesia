<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactEventApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_event_application_form_renders_create_and_edit_modes(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);
        $event->update(['google_maps_link' => 'https://maps.app.goo.gl/KediriVenue']);

        $this->actingAs($owner)
            ->get(route('event-applications.create'))
            ->assertOk()
            ->assertSee(route('react.event-applications.create'), false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($owner)
            ->get(route('react.event-applications.create'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="event-application"', false)
            ->assertViewHas('reactEventApplicationProps', function (array $props): bool {
                return $props['isEditing'] === false
                    && $props['event'] === null
                    && $props['oldInput']['event_tier'] === Event::TIER_FULL
                    && $props['routes']['store'] === route('react.event-applications.store')
                    && $props['routes']['update'] === null
                    && isset($props['presets']['regulations']['options'][0])
                    && isset($props['tiers']['advertisement']['value'], $props['tiers']['full']['value']);
            });

        $this->actingAs($owner)
            ->get(route('event-applications.edit', $event))
            ->assertOk()
            ->assertSee(route('react.event-applications.edit', $event), false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($owner)
            ->get(route('react.event-applications.edit', $event))
            ->assertOk()
            ->assertSee('data-page="event-application"', false)
            ->assertViewHas('reactEventApplicationProps', function (array $props) use ($event): bool {
                return $props['isEditing'] === true
                    && $props['event']['id'] === $event->id
                    && $props['event']['statusLabel'] === 'Menunggu persetujuan Admin'
                    && $props['routes']['update'] === route('react.event-applications.update', $event)
                    && $props['oldInput']['name'] === 'Kediri Roller Cup'
                    && $props['oldInput']['google_maps_link'] === 'https://maps.app.goo.gl/KediriVenue'
                    && $props['oldInput']['categories'] === "Beginner\nNon-Beginner"
                    && $props['oldInput']['schedule'] === "Hari pertama — pembukaan\nHari kedua — final";
            });
    }

    public function test_react_application_store_creates_pending_event_and_update_returns_to_dashboard(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);

        $this->actingAs($owner)
            ->post(route('react.event-applications.store'), $this->validApplication([
                'google_maps_link' => 'https://maps.app.goo.gl/KediriVenue',
            ]))
            ->assertRedirect(route('guest.dashboard'))
            ->assertSessionHas('status');

        $event = Event::query()->firstOrFail();
        $this->assertSame('pending', $event->status);
        $this->assertSame($owner->id, $event->submitted_by);
        $this->assertSame(['Beginner', 'Non-Beginner'], $event->categories);
        $this->assertSame('https://maps.app.goo.gl/KediriVenue', $event->google_maps_link);

        $this->actingAs($owner)
            ->put(route('react.event-applications.update', $event), $this->validApplication([
                'name' => 'Kediri Roller Cup Edisi React',
                'google_maps_link' => 'https://www.google.com/maps/place/GOR+Jayabaya',
            ]))
            ->assertRedirect(route('guest.dashboard'))
            ->assertSessionHas('status');

        $this->assertSame('Kediri Roller Cup Edisi React', $event->fresh()->name);
        $this->assertSame('https://www.google.com/maps/place/GOR+Jayabaya', $event->fresh()->google_maps_link);
    }

    public function test_react_application_requires_ownership_and_valid_input(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $stranger = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);

        $this->actingAs($stranger)
            ->get(route('react.event-applications.edit', $event))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->put(route('react.event-applications.update', $event), $this->validApplication())
            ->assertForbidden();

        $this->actingAs($owner)
            ->from(route('react.event-applications.create'))
            ->followingRedirects()
            ->post(route('react.event-applications.store'), ['name' => ''])
            ->assertOk()
            ->assertSee('data-page="event-application"', false)
            ->assertViewHas('reactEventApplicationProps', function (array $props): bool {
                return count($props['errors']['name'] ?? []) > 0
                    && $props['oldInput']['name'] === '';
            });
    }

    public function test_react_application_supports_advertisement_tier(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $startDate = today()->addMonth();

        $this->actingAs($owner)
            ->post(route('react.event-applications.store'), [
                'event_tier' => Event::TIER_ADVERTISEMENT,
                'name' => 'Event Iklan Gratis',
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
                'venue' => 'GOR Jayabaya',
                'venue_address' => 'Kota Kediri',
                'scale' => 'Kota',
                'short_description' => 'Informasi event sepatu roda.',
                'organizer_whatsapp' => '081222333444',
            ])
            ->assertRedirect(route('guest.dashboard'));

        $event = Event::query()->firstOrFail();
        $this->assertSame(Event::TIER_ADVERTISEMENT, $event->event_tier);
        $this->assertSame([], $event->categories);
    }

    public function test_react_form_shows_verification_notice_for_unverified_create(): void
    {
        $unverified = User::factory()->unverified()->create(['role' => 'club_manager']);

        $this->actingAs($unverified)
            ->get(route('react.event-applications.create'))
            ->assertRedirect(route('verification.notice'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validApplication(array $overrides = []): array
    {
        $startDate = today()->addMonth();

        return [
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
            'categories' => "Beginner\nNon-Beginner",
            'races' => "Classic Slalom\nSpeed Slalom\nSkate Cross",
            'registration_deadline' => $startDate->copy()->subDay()->format('Y-m-d'),
            'registration_info' => 'Daftar melalui portal Inlinesia.',
            'fees' => 'Biaya dibayar kepada penyelenggara.',
            'is_free' => '0',
            'force_majeure' => 'Panitia akan mengumumkan perubahan jadwal.',
            'schedule' => "Hari pertama — pembukaan\nHari kedua — final",
            ...$overrides,
        ];
    }

    private function createEvent(User $submitter): Event
    {
        $startDate = today()->addMonth();

        return Event::create([
            'submitted_by' => $submitter->id,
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
            'categories' => ['Beginner', 'Non-Beginner'],
            'category_rules' => [
                [
                    'name' => 'Junior Putra',
                    'birth_date_from' => '2010-01-01',
                    'birth_date_to' => '2020-12-31',
                    'genders' => ['male'],
                    'races' => ['Classic Slalom', 'Speed Slalom', 'Skate Cross'],
                ],
            ],
            'races' => ['Classic Slalom', 'Speed Slalom', 'Skate Cross'],
            'registration_deadline' => $startDate->copy()->subDay()->format('Y-m-d'),
            'registration_info' => 'Daftar melalui portal Inlinesia.',
            'fees' => 'Biaya dibayar kepada penyelenggara.',
            'force_majeure' => 'Panitia akan mengumumkan perubahan jadwal.',
            'schedule' => ['Hari pertama — pembukaan', 'Hari kedua — final'],
            'status' => 'pending',
        ]);
    }
}
