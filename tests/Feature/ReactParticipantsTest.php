<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactParticipantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_the_react_participants_list(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);
        $athlete = User::factory()->create(['role' => 'individual', 'email' => 'atlet@example.test']);
        $this->createRegistration($event, $athlete, 'Atlet React Satu');

        $this->actingAs($owner)
            ->get(route('events.registrations.index', $event))
            ->assertOk()
            ->assertSee(route('react.events.registrations.index', $event), false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($owner)
            ->get(route('react.events.registrations.index', $event))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="participants"', false)
            ->assertViewHas('reactParticipantsProps', function (array $props) use ($event): bool {
                $row = $props['registrations'][0] ?? null;

                return $props['canManage'] === true
                    && $props['event']['id'] === $event->id
                    && $props['total'] === 1
                    && $props['routes']['bladeIndex'] === route('events.registrations.index', $event)
                    && $row !== null
                    && $row['participantName'] === 'Atlet React Satu'
                    && $row['email'] === 'atlet@example.test'
                    && $row['identity'] !== null
                    && $row['paymentLabel'] === 'Belum bayar'
                    && $row['statusLabel'] === 'Menunggu'
                    && $row['feeLabel'] !== null
                    && is_string($row['editUrl'])
                    && $row['updateUrl'] === route('events.registrations.update', [$event, $registrations[0] ?? $event->registrations()->firstOrFail()])
                    && $row['edit']['participantName'] === 'Atlet React Satu'
                    && $row['edit']['nik'] === '3515014402100001'
                    && $row['edit']['races'] === ['Classic Slalom'];
            });
    }

    public function test_public_roster_hides_private_fields_for_regular_users(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner, ['participants_published' => true]);
        $viewer = User::factory()->create(['role' => 'individual']);
        $athlete = User::factory()->create(['role' => 'individual']);
        $this->createRegistration($event, $athlete, 'Atlet Terlihat', ['payment_status' => 'paid']);

        $this->actingAs($viewer)
            ->get(route('react.events.registrations.index', $event))
            ->assertOk()
            ->assertViewHas('reactParticipantsProps', function (array $props): bool {
                $row = $props['registrations'][0] ?? null;

                return $props['canManage'] === false
                    && $row !== null
                    && $row['participantName'] === 'Atlet Terlihat'
                    && $row['identity'] === null
                    && $row['email'] === null
                    && $row['address'] === null
                    && $row['whatsapp'] === null
                    && $row['paymentStatus'] === null
                    && $row['feeLabel'] === null;
            });
    }

    public function test_unreleased_roster_shows_the_react_notice_page(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);
        $viewer = User::factory()->create(['role' => 'individual']);

        $this->actingAs($viewer)
            ->get(route('react.events.registrations.index', $event))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="participants-notice"', false);
    }

    public function test_react_participants_filters_and_sorts(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);
        $this->createRegistration($event, User::factory()->create(), 'Budi Slalom', ['category' => 'Dewasa Putra']);
        $this->createRegistration($event, User::factory()->create(), 'Sinta Speed', ['category' => 'Dewasa Putri', 'gender' => 'female']);

        $this->actingAs($owner)
            ->get(route('react.events.registrations.index', [
                'event' => $event,
                'q' => 'Sinta',
                'category' => 'Dewasa Putri',
                'sort' => 'nama',
                'direction' => 'desc',
            ]))
            ->assertOk()
            ->assertViewHas('reactParticipantsProps', function (array $props): bool {
                return $props['total'] === 1
                    && $props['registrations'][0]['participantName'] === 'Sinta Speed'
                    && $props['filters']['q'] === 'Sinta'
                    && $props['sort']['direction'] === 'desc';
            });
    }

    public function test_react_participants_exposes_race_order_editing_to_managers_only(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);
        $this->createRegistration($event, User::factory()->create(), 'Atlet Lunas', ['payment_status' => 'paid']);

        $this->actingAs($owner)
            ->get(route('react.events.registrations.index', $event))
            ->assertOk()
            ->assertViewHas('reactParticipantsProps', function (array $props) use ($event): bool {
                return $props['raceOrderUrl'] === route('events.registrations.race-order.update', $event)
                    && count($props['raceOrder']) === 1
                    && $props['raceOrder'][0]['category'] === 'Dewasa Putra'
                    && $props['raceOrder'][0]['race'] === 'Classic Slalom'
                    && $props['raceOrder'][0]['bracketUrl'] !== null;
            });

        $event->update(['participants_published' => true]);
        $viewer = User::factory()->create(['role' => 'individual']);
        $this->actingAs($viewer)
            ->get(route('react.events.registrations.index', $event))
            ->assertOk()
            ->assertViewHas('reactParticipantsProps', function (array $props): bool {
                return $props['raceOrderUrl'] === null
                    && $props['raceOrder'] === [];
            });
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
            'category_rules' => [['name' => 'Dewasa Putra', 'genders' => ['male'], 'races' => ['Classic Slalom'], 'package_fee' => 150000]],
            'races' => ['Classic Slalom', 'Speed Slalom'],
            'schedule' => ['Hari pertama — pembukaan'],
            'status' => 'approved',
            'registration_open' => true,
            'participants_published' => false,
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createRegistration(Event $event, User $user, string $name, array $overrides = []): EventRegistration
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
            'address' => 'Jl. Contoh 1',
            'guardian_name' => 'Wali',
            'whatsapp' => '081234567890',
            'races' => ['Classic Slalom'],
            'category' => 'Dewasa Putra',
            'fee_total' => 150000,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            ...$overrides,
        ]);
    }
}
