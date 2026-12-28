<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactEventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_registration_page_renders_event_data_and_links_from_blade(): void
    {
        $event = $this->createEvent();
        $user = User::factory()->create([
            'role' => 'individual',
            'name' => 'Pengguna Lomba',
            'phone' => '081233334444',
        ]);

        $this->actingAs($user)
            ->get(route('events.registration.create', $event))
            ->assertOk()
            ->assertSee(route('react.events.registration.create', $event), false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($user)
            ->get(route('react.events.registration.create', $event))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="event-registration"', false)
            ->assertViewHas('reactEventRegistrationProps', function (array $props) use ($event): bool {
                return $props['event']['id'] === $event->id
                    && $props['event']['name'] === 'Kediri Roller Cup'
                    && $props['event']['startDate'] === $event->start_date->format('Y-m-d')
                    && $props['event']['races'] === ['Classic Slalom', 'Speed Slalom']
                    && $props['event']['categoryRules'][0]['name'] === 'Junior Putra'
                    && $props['event']['categoryStatuses']['Junior Putra']['open'] === true
                    && $props['routes']['store'] === route('react.events.registration.store', $event)
                    && $props['routes']['nikLookup'] === route('nik.lookup')
                    && $props['oldInput']['participant_name'] === 'Pengguna Lomba'
                    && $props['oldInput']['whatsapp'] === '081233334444'
                    && $props['oldInput']['is_foreign_national'] === '0';
            });
    }

    public function test_react_registration_store_saves_the_registration(): void
    {
        $event = $this->createEvent();
        $user = User::factory()->create(['role' => 'individual']);
        $birthDate = $event->start_date->copy()->subYears(12)->format('Y-m-d');

        $this->actingAs($user)
            ->post(route('react.events.registration.store', $event), [
                'nik' => $this->nikFor('male', $birthDate, 50),
                'participant_name' => 'Atlet React',
                'gender' => 'male',
                'date_of_birth' => $birthDate,
                'address' => 'Kediri',
                'guardian_name' => 'Wali Atlet',
                'whatsapp' => '081234567890',
                'races' => ['Classic Slalom'],
            ])
            ->assertRedirect(route('guest.dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('event_registrations', 1);
        $this->assertSame('Atlet React', EventRegistration::query()->firstOrFail()->participant_name);
    }

    public function test_react_registration_returns_old_input_and_errors_to_the_react_page(): void
    {
        $event = $this->createEvent();
        $user = User::factory()->create(['role' => 'individual']);

        $this->actingAs($user)
            ->from(route('react.events.registration.create', $event))
            ->followingRedirects()
            ->post(route('react.events.registration.store', $event), [
                'nik' => '',
                'participant_name' => 'Atlet Gagal',
                'gender' => 'male',
                'date_of_birth' => '2014-01-01',
                'address' => 'Kediri',
                'guardian_name' => 'Wali Atlet',
                'whatsapp' => '081234567890',
                'races' => ['Classic Slalom'],
            ])
            ->assertOk()
            ->assertSee('data-page="event-registration"', false)
            ->assertViewHas('reactEventRegistrationProps', function (array $props): bool {
                return $props['oldInput']['participant_name'] === 'Atlet Gagal'
                    && $props['oldInput']['races'] === ['Classic Slalom']
                    && in_array('Isi NIK 16 digit, atau pilih warga negara lain lalu isi nomor paspor.', $props['validationErrors'], true);
            });

        $this->assertDatabaseCount('event_registrations', 0);
    }

    public function test_react_registration_form_guards_event_state(): void
    {
        $user = User::factory()->create(['role' => 'individual']);
        $event = $this->createEvent();
        $event->update(['registration_open' => false]);

        $this->actingAs($user)
            ->get(route('react.events.registration.create', $event))
            ->assertStatus(409);

        $event->update(['registration_open' => true, 'status' => 'pending']);

        $this->actingAs($user)
            ->get(route('react.events.registration.create', $event))
            ->assertNotFound();
    }

    public function test_react_event_listing_links_registration_to_the_react_form(): void
    {
        $event = $this->createEvent();
        $user = User::factory()->create(['role' => 'individual']);

        $this->actingAs($user)
            ->get(route('react.events.index'))
            ->assertOk()
            ->assertViewHas('reactEventsProps', function (array $props) use ($event): bool {
                $entry = collect($props['events'])->firstWhere('id', $event->id);

                return $entry !== null
                    && $entry['registrationAction']['url'] === route('react.events.registration.create', $event);
            });
    }

    private function createEvent(): Event
    {
        $startDate = today()->addMonth();

        return Event::create([
            'submitted_by' => User::factory()->create(['role' => 'club_manager'])->id,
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
                    'name' => 'Junior Putra',
                    'birth_date_from' => '2000-01-01',
                    'birth_date_to' => '2020-12-31',
                    'genders' => ['male'],
                    'races' => ['Classic Slalom', 'Speed Slalom'],
                ],
                [
                    'name' => 'Junior Putri',
                    'birth_date_from' => '2000-01-01',
                    'birth_date_to' => '2020-12-31',
                    'genders' => ['female'],
                    'races' => ['Classic Slalom', 'Speed Slalom'],
                ],
            ],
            'races' => ['Classic Slalom', 'Speed Slalom'],
            'registration_deadline' => $startDate->copy()->subDay()->format('Y-m-d'),
            'registration_info' => 'Daftar melalui portal Inlinesia.',
            'fees' => 'Biaya dibayar kepada penyelenggara.',
            'force_majeure' => 'Panitia akan mengumumkan perubahan jadwal.',
            'schedule' => ['Hari pertama — pembukaan'],
            'status' => 'approved',
            'registration_open' => true,
        ]);
    }
}
